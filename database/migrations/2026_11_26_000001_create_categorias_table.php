<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            // Un solo nivel de subcategoría: el servicio impide anidar más.
            $tabla->foreignId('parent_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $tabla->string('nombre', 80);
            $tabla->string('slug', 90);
            $tabla->unsignedSmallInteger('orden')->default(0);
            $tabla->boolean('activa')->default(true);
            $tabla->string('imagen_public_id', 255)->nullable();
            $tabla->timestamps();
            $tabla->softDeletes();

            // Borrado lógico dentro de la llave única (ver anexo del diseño).
            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['tienda_id', 'slug', 'vigente'], 'categorias_tienda_slug_vigente_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
