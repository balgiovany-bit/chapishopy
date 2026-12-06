<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lista de deseos del comprador (05/12/2026, aprobada por el usuario). Un
 * favorito es una marca del comprador, no un documento: al quitarlo se borra
 * la fila. La llave única impide que el doble clic lo duplique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favoritos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->timestamp('created_at')->nullable();

            $tabla->unique(['tienda_id', 'cliente_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favoritos');
    }
};
