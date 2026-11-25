<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Páginas de contenido de la vitrina. El contenido llega ya saneado con lista blanca.
        Schema::create('paginas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('titulo', 120);
            $tabla->string('slug', 130);
            $tabla->mediumText('contenido');
            $tabla->boolean('publicada')->default(false);
            $tabla->unsignedSmallInteger('orden')->default(0);
            $tabla->string('meta_titulo', 70)->nullable();
            $tabla->string('meta_descripcion', 160)->nullable();
            $tabla->timestamps();
            $tabla->softDeletes();

            // Borrado lógico dentro de la llave única (ver anexo del diseño).
            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['tienda_id', 'slug', 'vigente'], 'paginas_tienda_slug_vigente_unique');
            $tabla->index(['tienda_id', 'publicada', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paginas');
    }
};
