<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Avísame cuando haya» (05/12/2026, aprobada por el usuario). avisado_at nulo
 * es un aviso pendiente; la tarea inventario:avisar-existencias lo marca con
 * una actualización condicional antes de encolar el correo, así que cada
 * aviso sale una sola vez. Si la variante se vuelve a agotar, el comprador lo
 * pide otra vez y la misma fila vuelve a quedar pendiente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_existencia', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->foreignId('variante_id')->constrained('variantes')->restrictOnDelete();
            $tabla->timestamp('created_at')->nullable();
            $tabla->timestamp('avisado_at')->nullable();

            $tabla->unique(['tienda_id', 'cliente_id', 'variante_id']);
            $tabla->index(['tienda_id', 'avisado_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_existencia');
    }
};
