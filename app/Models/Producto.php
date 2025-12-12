<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = ['nombre', 'descripcion', 'categoria', 'volumen_ml', 'precio_venta', 'stock_actual', 'stock_minimo', 'estado'];

    public function kardex()
    {
        return $this->hasMany(Kardex::class);
    }
    
    public function lotes()
    {
        return $this->hasMany(CompraDetalle::class)
                    ->where('cantidad_disponible', '>', 0)
                    ->orderBy('fecha_ingreso', 'asc');
    }
}