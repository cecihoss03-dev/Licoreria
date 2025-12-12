<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function index() {
        $productos = Producto::paginate(10);
        return view('productos.index', compact('productos'));
    }
    public function create() {
        return view('productos.create');
    }
    public function store(Request $request) {
        $data = $request->validate(['nombre' => 'required|string|max:255', 'codigo' => 'nullable|string|max:50|unique:productos', 'descripcion' => 'nullable|string', 'precio_venta' => 'required|numeric|min:0.01', ]);
        Producto::create($data);
        return redirect()->route('productos.index')->with('success', 'Producto creado exitosamente.');
    }
    public function show(Producto $producto) {
        return view('productos.show', compact('producto'));
    }
    public function edit(Producto $producto) {
        return view('productos.edit', compact('producto'));
    }
    public function update(Request $request, Producto $producto) {
        $data = $request->validate(['nombre' => 'required|string|max:255', 'codigo' => 'nullable|string|max:50|unique:productos,codigo,' . $producto->id, 'descripcion' => 'nullable|string', 'precio_venta' => 'required|numeric|min:0.01', ]);
        $producto->update($data);
        return redirect()->route('productos.index')->with('success', 'Producto actualizado exitosamente.');
    }
    public function destroy(Producto $producto) {
        $producto->delete();
        return redirect()->route('productos.index')->with('success', 'Producto eliminado exitosamente.');
    }
}
