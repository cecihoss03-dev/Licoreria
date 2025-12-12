<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores'); 
            $table->date('fecha');
            $table->string('numero_documento', 100);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('impuesto', 10, 2); 
            $table->decimal('total', 10, 2);
            $table->string('estado', 20)->default('pagada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras'); // Acción de reversión
    }
};
