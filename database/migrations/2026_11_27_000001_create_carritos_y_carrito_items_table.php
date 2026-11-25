<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El carrito vive en la base, no en la sesión: sobrevive al navegador y a las réplicas.
        Schema::create('carritos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            // SHA-256 del token de la cookie: con la base sola no se suplanta a un visitante.
            $tabla->char('token', 64)->unique();
            $tabla->string('estado', 20)->default('activo');
            $tabla->timestamp('ultima_actividad_at')->nullable();
            $tabla->timestamp('recordatorio_enviado_at')->nullable();
            // La llave foránea a pedidos llega con su tabla, en la fase 4.
            $tabla->unsignedBigInteger('pedido_id')->nullable();
            $tabla->timestamps();

            // La tarea de carrito abandonado filtra por estado y antigüedad.
            $tabla->index(['tienda_id', 'estado', 'ultima_actividad_at']);
        });

        // Sin precios (regla 12): el total se recalcula siempre desde la variante.
        Schema::create('carrito_items', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('carrito_id')->constrained('carritos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('variante_id')->constrained('variantes')->restrictOnDelete();
            $tabla->unsignedSmallInteger('cantidad');
            $tabla->timestamps();

            $tabla->unique(['carrito_id', 'variante_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrito_items');
        Schema::dropIfExists('carritos');
    }
};
