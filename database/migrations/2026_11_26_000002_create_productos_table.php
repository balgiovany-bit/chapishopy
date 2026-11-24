<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sin precio ni stock: viven en las variantes.
        Schema::create('productos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $tabla->string('nombre', 150);
            $tabla->string('slug', 170);
            $tabla->text('descripcion')->nullable();
            $tabla->string('descripcion_corta', 300)->nullable();
            $tabla->boolean('activo')->default(false);
            $tabla->boolean('destacado')->default(false);
            $tabla->string('meta_titulo', 70)->nullable();
            $tabla->string('meta_descripcion', 160)->nullable();
            $tabla->timestamps();
            $tabla->softDeletes();

            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['tienda_id', 'slug', 'vigente'], 'productos_tienda_slug_vigente_unique');
            $tabla->index(['tienda_id', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
