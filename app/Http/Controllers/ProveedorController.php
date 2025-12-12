<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index() {
        $proveedores = Proveedor::paginate(10);
        return view('proveedores.index', compact('proveedores'));
    }
    public function create() {
        return view('proveedores.create');
    }
    public function store(Request $request) {
        $data = $request->validate(['nombre' => 'required|string|max:255', 'contacto' => 'nullable|string|max:255', 'telefono' => 'nullable|string|max:50', 'direccion' => 'nullable|string|max:255', ]);
        Proveedor::create($data);
        return redirect()->route('proveedores.index')->with('success', 'Proveedor creado exitosamente.');
    }
    public function show(Proveedor $proveedor) {
        return view('proveedores.show', compact('proveedor'));
    }
    public function edit(Proveedor $proveedor) {
        return view('proveedores.edit', compact('proveedor'));
    }
    public function update(Request $request, Proveedor $proveedor) {
        $data = $request->validate(['nombre' => 'required|string|max:255', 'contacto' => 'nullable|string|max:255', 'telefono' => 'nullable|string|max:50', 'direccion' => 'nullable|string|max:255', ]);
        $proveedor->update($data);
        return redirect()->route('proveedores.index')->with('success', 'Proveedor actualizado exitosamente.');
    }
    public function destroy(Proveedor $proveedor) {
        $proveedor->delete();
        return redirect()->route('proveedores.index')->with('success', 'Proveedor eliminado exitosamente.');
    }
}
