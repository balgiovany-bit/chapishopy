<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Consecutivos por tienda (pedidos; después series de factura y notas de crédito).
        // Nunca MAX + 1: se incrementan con la fila bloqueada dentro de la transacción.
        Schema::create('contadores', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('clave', 40);
            $tabla->unsignedBigInteger('valor')->default(0);
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contadores');
    }
};
