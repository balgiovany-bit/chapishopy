<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Productos «solo vitrina» (decisión del usuario, 02/12/2026): armas,
     * municiones o lo que el dueño marque se muestran con su precio y dónde
     * conseguirlos, pero no se venden en línea ni se publica cuántos hay.
     * Las sucursales (puntos de retiro) llevan su punto en el mapa para
     * «Dónde conseguirlo».
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->boolean('solo_vitrina')->default(false)->after('destacado');
        });

        Schema::table('puntos_retiro', function (Blueprint $tabla) {
            $tabla->decimal('latitud', 9, 6)->nullable()->after('direccion');
            $tabla->decimal('longitud', 9, 6)->nullable()->after('latitud');
        });
    }

    public function down(): void
    {
        Schema::table('puntos_retiro', fn (Blueprint $tabla) => $tabla->dropColumn(['latitud', 'longitud']));
        Schema::table('productos', fn (Blueprint $tabla) => $tabla->dropColumn('solo_vitrina'));
    }
};
