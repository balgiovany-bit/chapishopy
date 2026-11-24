<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El public_id de Cloudinary, nunca la URL ni el nombre original del archivo.
        Schema::create('imagenes_producto', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('public_id', 255);
            $tabla->unsignedSmallInteger('orden')->default(0);
            $tabla->string('texto_alternativo', 150)->nullable();
            $tabla->timestamps();

            $tabla->index(['tienda_id', 'producto_id']);
        });

        // Libro de inventario: solo se inserta.
        Schema::create('movimientos_inventario', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('variante_id')->constrained('variantes')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('tipo', 20);
            $tabla->integer('cantidad');
            $tabla->unsignedInteger('stock_resultante');
            $tabla->string('referencia_tipo', 100)->nullable();
            $tabla->unsignedBigInteger('referencia_id')->nullable();
            $tabla->string('nota', 255)->nullable();
            $tabla->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamp('created_at')->useCurrent();

            $tabla->index(['tienda_id', 'variante_id', 'created_at']);
            $tabla->index(['referencia_tipo', 'referencia_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
        Schema::dropIfExists('imagenes_producto');
    }
};
