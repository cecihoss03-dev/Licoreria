<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaDetalle;
use App\Models\Kardex;
use Illuminate\Support\Facades\DB;
use Exception;

class InventarioService
{
    // Tasa de Impuesto al Valor Agregado (IVA)
    protected $tasaIVA = 0.13; 

    /**
     * Registra una compra, crea lotes PEPS, actualiza stock y alimenta el Kardex.
     * Es la operación de ENTRADA de inventario.
     * * @param array $data Los datos de la compra.
     * @return Compra La instancia de la compra registrada.
     */
    public function registrarCompra(array $data): Compra
    {
        // Usamos una transacción para garantizar que la compra, lotes, stock y kardex se sincronicen o se reviertan.
        return DB::transaction(function () use ($data) {
            
            // 1. Cálculo del Total y Fiscal de la Compra
            $subtotalGlobal = array_sum(array_column($data['items'], 'subtotal')); 
            $impuestoGlobal = $subtotalGlobal * $this->tasaIVA;
            $totalGlobal = $subtotalGlobal + $impuestoGlobal;

            // 2. Crear la Cabecera de Compra
            $compra = Compra::create([
                'proveedor_id' => $data['proveedor_id'],
                'fecha' => $data['fecha'], 
                'numero_documento' => $data['numero_documento'],
                'subtotal' => $subtotalGlobal,
                'impuesto' => $impuestoGlobal,
                'total' => $totalGlobal,
            ]);

            // 3. Procesar cada ITEM de la compra
            foreach ($data['items'] as $item) {
                $productoId = $item['producto_id'];
                $cantidad = $item['cantidad'];
                $costoUnitario = $item['costo_unitario'];
                $subtotalLinea = $cantidad * $costoUnitario;

                // 3.1 Bloquear el Producto (para evitar concurrencia)
                $producto = Producto::lockForUpdate()->find($productoId);
                if (!$producto) {
                    throw new Exception("Producto no encontrado.");
                }
                
                // 3.2 Crear el Lote de Inventario (CompraDetalle, base del PEPS)
                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costoUnitario,
                    'subtotal' => $subtotalLinea,
                    'fecha_ingreso' => $compra->fecha,
                    'cantidad_disponible' => $cantidad, // Lote completo disponible para venta
                ]);

                // 3.3 Actualizar Stock General
                $producto->increment('stock_actual', $cantidad);

                // 3.4 ALIMENTAR EL KARDEX (Registro de la Entrada)
                
                // Cálculo de Saldo Valor usando Costo Promedio Ponderado (CPP) para el saldo
                $stockAnterior = $producto->stock_actual - $cantidad;
                $costoAntiguo = $stockAnterior > 0 ? $producto->saldo_valor / $stockAnterior : 0;
                
                $saldoCantidadNueva = $producto->stock_actual;
                $saldoValorNuevo = ($stockAnterior * $costoAntiguo) + ($cantidad * $costoUnitario);
                
                // Actualizar el saldo valor en el modelo Producto 
                $producto->saldo_valor = $saldoValorNuevo;
                $producto->save();
                
                Kardex::create([
                    'producto_id' => $productoId,
                    'fecha' => now(),
                    'tipo' => 'entrada',
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costoUnitario,
                    'saldo_cantidad' => $saldoCantidadNueva,
                    'saldo_valor' => $saldoValorNuevo,
                    'referencia_id' => $compra->id,
                    'referencia_tipo' => 'compra'
                ]);
            }

            return $compra;
        });
    }
    
    /**
     * Registra una venta, consume lotes PEPS, actualiza stock y alimenta el Kardex.
     * Es la operación de SALIDA de inventario (Costo de Mercancía Vendida).
     * * @param array $data Los datos de la venta.
     * @return Venta La instancia de la venta registrada.
     * @throws Exception Si no hay suficiente stock.
     */
    public function registrarVenta(array $data): Venta
    {
        // Usamos una transacción para garantizar la integridad de la salida.
        return DB::transaction(function () use ($data) {
            
            // 1. Cálculo del Total de la Venta
            $subtotalGlobal = array_sum(array_column($data['items'], 'subtotal_venta')); 
            $impuestoGlobal = $subtotalGlobal * $this->tasaIVA;
            $totalGlobal = $subtotalGlobal + $impuestoGlobal;
            
            $costoTotalVendido = 0; 

            // 2. Crear la Cabecera de Venta
            $venta = Venta::create([
                'cliente_id' => $data['cliente_id'],
                'fecha' => $data['fecha'],
                'subtotal' => $subtotalGlobal,
                'impuesto' => $impuestoGlobal,
                'total' => $totalGlobal,
            ]);

            // 3. Procesar cada ITEM de la venta
            foreach ($data['items'] as $item) {
                $productoId = $item['producto_id'];
                $cantidadVenta = $item['cantidad'];
                $precioUnitarioVenta = $item['precio_unitario'];
                $subtotalVenta = $cantidadVenta * $precioUnitarioVenta;
                
                $cantidadRestante = $cantidadVenta;
                $costoVendidoLinea = 0; // Costo de la mercancía vendida para esta línea

                // 3.1 Bloquear el Producto y verificar Stock
                $producto = Producto::lockForUpdate()->find($productoId);
                if (!$producto || $producto->stock_actual < $cantidadVenta) {
                    throw new Exception("Stock insuficiente para el producto: {$producto->nombre}. Stock actual: {$producto->stock_actual}");
                }
                
                // 3.2 Obtener Lotes disponibles (PEPS/FIFO: Ordenados por fecha de ingreso ascendente)
                $lotesDisponibles = CompraDetalle::where('producto_id', $productoId)
                    ->where('cantidad_disponible', '>', 0)
                    ->orderBy('fecha_ingreso', 'asc') 
                    ->get();

                // 3.3 Consumir los lotes PEPS (Primeros en entrar, Primeros en salir)
                foreach ($lotesDisponibles as $lote) {
                    if ($cantidadRestante <= 0) break;

                    $consumoDelLote = min($cantidadRestante, $lote->cantidad_disponible);
                    
                    // Actualizar el lote
                    $lote->cantidad_disponible -= $consumoDelLote;
                    $lote->save();

                    // Acumular costo para el Kardex
                    $costoConsumido = $consumoDelLote * $lote->costo_unitario;
                    $costoVendidoLinea += $costoConsumido;
                    $cantidadRestante -= $consumoDelLote;

                    // 3.4 Registrar Detalle de Venta
                    VentaDetalle::create([
                        'venta_id' => $venta->id,
                        'producto_id' => $productoId,
                        // Asumimos que incluiste el campo compra_detalle_id en VentaDetalle para trazabilidad
                        // 'compra_detalle_id' => $lote->id, 
                        'cantidad' => $consumoDelLote,
                        'precio_unitario' => $precioUnitarioVenta,
                        'costo_peps' => $lote->costo_unitario,
                        'subtotal' => $consumoDelLote * $precioUnitarioVenta,
                    ]);
                }
                
                // 3.5 Actualizar Stock General y Costo Total Vendido
                $producto->decrement('stock_actual', $cantidadVenta);
                $costoTotalVendido += $costoVendidoLinea;
                
                // 3.6 ALIMENTAR EL KARDEX (Registro de la Salida)
                
                // Recalcular saldo Kardex después de la salida
                $saldoCantidadNueva = $producto->stock_actual;
                $saldoValorNuevo = $producto->saldo_valor - $costoVendidoLinea; 
                
                // Actualizar el saldo valor en el producto
                $producto->saldo_valor = $saldoValorNuevo;
                $producto->save();
                
                Kardex::create([
                    'producto_id' => $productoId,
                    'fecha' => now(),
                    'tipo' => 'salida',
                    'cantidad' => $cantidadVenta,
                    'costo_unitario' => $costoVendidoLinea / $cantidadVenta, // Costo promedio de los lotes consumidos
                    'saldo_cantidad' => $saldoCantidadNueva,
                    'saldo_valor' => $saldoValorNuevo,
                    'referencia_id' => $venta->id,
                    'referencia_tipo' => 'venta'
                ]);
            }
            
            // Actualizar el costo total de la venta en la cabecera (campo opcional en Venta)
            // $venta->costo_total = $costoTotalVendido;
            // $venta->save();

            return $venta;
        });
    }
}