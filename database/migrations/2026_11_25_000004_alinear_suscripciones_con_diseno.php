<?php

use App\Models\Suscripcion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * suscripciones según el diseño v2: fechas con sufijo _at, fin de prueba,
 * motivo del cambio y estados en minúsculas (se agrega "suspendida").
 */
return new class extends Migration
{
    private const ESTADOS = ['PRUEBA' => 'prueba', 'ACTIVA' => 'activa', 'VENCIDA' => 'vencida', 'CANCELADA' => 'cancelada'];

    public function up(): void
    {
        Schema::table('suscripciones', function (Blueprint $tabla) {
            $tabla->renameColumn('inicia_en', 'inicia_at');
            $tabla->renameColumn('vence_en', 'termina_at');
            $tabla->renameColumn('cancelada_en', 'cancelada_at');
        });

        Schema::table('suscripciones', function (Blueprint $tabla) {
            $tabla->timestamp('prueba_hasta')->nullable()->after('termina_at');
            $tabla->string('motivo', 500)->nullable()->after('cancelada_at');
        });

        foreach (self::ESTADOS as $antes => $despues) {
            Suscripcion::where('estado', $antes)->toBase()->update(['estado' => $despues]);
        }
    }

    public function down(): void
    {
        foreach (array_flip(self::ESTADOS) + ['suspendida' => 'VENCIDA'] as $antes => $despues) {
            Suscripcion::where('estado', $antes)->toBase()->update(['estado' => $despues]);
        }

        Schema::table('suscripciones', function (Blueprint $tabla) {
            $tabla->dropColumn(['prueba_hasta', 'motivo']);
        });

        Schema::table('suscripciones', function (Blueprint $tabla) {
            $tabla->renameColumn('inicia_at', 'inicia_en');
            $tabla->renameColumn('termina_at', 'vence_en');
            $tabla->renameColumn('cancelada_at', 'cancelada_en');
        });
    }
};
