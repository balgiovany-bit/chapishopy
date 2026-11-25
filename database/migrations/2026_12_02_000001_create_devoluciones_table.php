<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La tienda registra qué vuelve; al aprobarla, el stock marcado reingresa y se emite la NCRE.
        Schema::create('devoluciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->unsignedInteger('numero');
            $tabla->string('motivo', 255);
            $tabla->string('estado', 12)->default('solicitada');
            // Costo de envío que se devuelve (0 salvo que la tienda lo marque). Se devuelve una sola vez por pedido.
            $tabla->decimal('monto_envio', 12, 2)->default(0);
            // El reembolso ocurre fuera del sistema (la tienda lo hace en su pasarela o banco); aquí solo se registra.
            $tabla->decimal('monto_reembolsado', 12, 2)->nullable();
            $tabla->string('metodo_reembolso', 20)->nullable();
            $tabla->foreignId('autorizada_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'numero']);
            $tabla->index(['tienda_id', 'estado']);
        });

        Schema::create('devolucion_items', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('devolucion_id')->constrained('devoluciones')->restrictOnDelete();
            $tabla->foreignId('pedido_item_id')->constrained('pedido_items')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->unsignedSmallInteger('cantidad');
            // Lo que se acredita por este renglón: su parte del total facturado, descuento incluido.
            $tabla->decimal('monto', 12, 2);
            $tabla->boolean('reingresa_stock')->default(true);
            $tabla->timestamps();

            $tabla->unique(['devolucion_id', 'pedido_item_id']);
        });

        // La llave que la fase 6 dejó pendiente: una nota de crédito por devolución.
        Schema::table('documentos_fiscales', function (Blueprint $tabla) {
            $tabla->foreign('devolucion_id')->references('id')->on('devoluciones')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documentos_fiscales', function (Blueprint $tabla) {
            $tabla->dropForeign(['devolucion_id']);
        });
        Schema::dropIfExists('devolucion_items');
        Schema::dropIfExists('devoluciones');
    }
};
