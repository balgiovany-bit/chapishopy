<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Búsqueda de la vitrina con el motor de MySQL, sin buscador externo.
        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->fullText(['nombre', 'descripcion_corta', 'descripcion'], 'productos_busqueda_fulltext');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->dropFullText('productos_busqueda_fulltext');
        });
    }
};
