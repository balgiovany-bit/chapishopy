<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solo reseña quien recibió el producto: pedido_id presente significa compra verificada.
        Schema::create('resenas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->foreignId('pedido_id')->nullable()->constrained('pedidos')->restrictOnDelete();
            $tabla->unsignedTinyInteger('calificacion');
            // Texto del cliente: la tienda lo aprueba, lo rechaza o lo responde, pero no lo edita.
            $tabla->string('comentario', 1000);
            $tabla->string('estado', 12)->default('pendiente');
            $tabla->string('respuesta_comercio', 1000)->nullable();
            $tabla->timestamps();

            $tabla->unique(['producto_id', 'cliente_id']);
            $tabla->index(['tienda_id', 'estado']);
            $tabla->index(['producto_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resenas');
    }
};
