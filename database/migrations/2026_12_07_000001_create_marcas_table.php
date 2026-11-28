<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marcas del catálogo (autorizadas el 27/11/2026). De cada tienda, con
     * borrado lógico y el patrón "vigente" en la llave única, como categorías.
     * El producto apunta a una marca opcional.
     */
    public function up(): void
    {
        Schema::create('marcas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('nombre', 80);
            $tabla->string('slug', 90);
            $tabla->timestamps();
            $tabla->softDeletes();

            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['tienda_id', 'slug', 'vigente'], 'marcas_tienda_slug_vigente_unique');
        });

        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->foreignId('marca_id')->nullable()->after('categoria_id')->constrained('marcas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->dropConstrainedForeignId('marca_id');
        });
        Schema::dropIfExists('marcas');
    }
};
