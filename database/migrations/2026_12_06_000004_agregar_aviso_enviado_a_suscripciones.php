<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alertas de suscripción (autorizadas el 27/11/2026). Guarda el último aviso
     * enviado de esta suscripción (7_dias, 1_dia, vencida, suspendida): la
     * actualización condicional sobre esta columna es lo que impide mandar el
     * mismo aviso dos veces. Una suscripción nueva empieza en nulo.
     */
    public function up(): void
    {
        Schema::table('suscripciones', function (Blueprint $tabla) {
            $tabla->string('aviso_enviado', 20)->nullable()->after('cancelada_at');
        });
    }

    public function down(): void
    {
        Schema::table('suscripciones', function (Blueprint $tabla) {
            $tabla->dropColumn('aviso_enviado');
        });
    }
};
