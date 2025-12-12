<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kardex', function (Blueprint $table) {
            $table->id();
            // Asegúrate de que la tabla padre exista (productos)
            $table->foreignId('producto_id')->constrained('productos');
            $table->dateTime('fecha');
            $table->enum('tipo', ['entrada', 'salida', 'ajuste']);
            
            $table->integer('cantidad');
            $table->decimal('costo_unitario', 10, 2);
            
            $table->integer('saldo_cantidad');
            $table->decimal('saldo_valor', 10, 2);
            
            $table->unsignedBigInteger('referencia_id');
            $table->string('referencia_tipo', 50); 
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kardex'); // Acción de reversión
    }
};