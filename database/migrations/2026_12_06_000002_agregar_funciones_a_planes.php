<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Funciones de personalización por plan (autorizado el 27/11/2026). Lista
     * de valores de FuncionPlan. Nulo significa "todas": así los planes que ya
     * existían no pierden nada hasta que la plataforma decida lo contrario.
     * A los tres planes conocidos se les da el reparto propuesto.
     */
    public function up(): void
    {
        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->json('funciones')->nullable()->after('comision_porcentaje');
        });

        $reparto = [
            'gratis' => [],
            'emprendedor' => ['tipografias_extra', 'secciones_portada', 'redes_whatsapp'],
            'comercio' => ['tipografias_extra', 'secciones_portada', 'redes_whatsapp', 'quitar_marca'],
        ];

        foreach ($reparto as $slug => $funciones) {
            Plan::where('slug', $slug)->update(['funciones' => json_encode($funciones)]);
        }
    }

    public function down(): void
    {
        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->dropColumn('funciones');
        });
    }
};
