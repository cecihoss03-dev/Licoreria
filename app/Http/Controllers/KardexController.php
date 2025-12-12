<?php

namespace App\Http\Controllers;

use App\Models\Kardex;
use App\Models\Producto;
use Illuminate\Http\Request;

class KardexController extends Controller
{
    public function index()
    {
        $productos = Producto::orderBy('nombre')->get();
        return view('kardex.index', compact('productos'));
    }

    public function show(int $productoId)
    {
        $producto = Producto::findOrFail($productoId);
        
        $movimientos = Kardex::where('producto_id', $productoId)
                              ->orderBy('fecha', 'asc')
                              ->orderBy('created_at', 'asc') 
                              ->get();
                              
        return view('kardex.show', compact('producto', 'movimientos'));
    }
    
    public function create() {}
    public function store(Request $request) {}
    public function edit($id) {}
    public function update(Request $request, $id) {}
    public function destroy($id) {}
}