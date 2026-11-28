<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «De qué se trata la tienda» y su rubro (autorizados el 27/11/2026):
     * texto breve para el directorio y la vitrina, y un valor de RubroTienda
     * para agruparla. Ambos opcionales.
     */
    public function up(): void
    {
        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->string('descripcion', 300)->nullable()->after('nombre');
            $tabla->string('rubro', 30)->nullable()->after('descripcion')->index();
        });
    }

    public function down(): void
    {
        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->dropIndex(['rubro']);
            $tabla->dropColumn(['descripcion', 'rubro']);
        });
    }
};
