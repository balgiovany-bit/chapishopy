<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Categorías «solo vitrina» (decisión del usuario, 03/12/2026): armas y
     * municiones nunca se venden en línea. Marcar la categoría deja en vitrina
     * todo lo que tiene y lo que entre después, también en sus subcategorías,
     * sin depender de que el dueño marque cada producto.
     */
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $tabla) {
            $tabla->boolean('solo_vitrina')->default(false)->after('activa');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', fn (Blueprint $tabla) => $tabla->dropColumn('solo_vitrina'));
    }
};
