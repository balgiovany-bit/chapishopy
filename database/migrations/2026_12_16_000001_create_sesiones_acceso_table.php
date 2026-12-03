<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de inicios de sesión del panel y de la plataforma (03/12/2026,
 * autorizada por el usuario). En el servidor las sesiones viven en Redis y no
 * se pueden listar: cada inicio de sesión deja aquí su registro, la sesión
 * guarda su id y el middleware sesion.acceso la cierra si se marcó cerrada.
 * No guarda el identificador de la sesión ni nada que sirva para suplantarla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_acceso', function (Blueprint $tabla) {
            $tabla->id();
            // «web» (users) o «plataforma» (administradores_plataforma): dos tablas, dos guards.
            $tabla->string('guard', 20);
            $tabla->unsignedBigInteger('usuario_id');
            $tabla->string('ip', 45)->nullable();
            $tabla->string('user_agent', 255)->nullable();
            $tabla->timestamp('iniciada_at');
            $tabla->timestamp('ultima_actividad_at');
            $tabla->timestamp('cerrada_at')->nullable();
            $tabla->string('motivo_cierre', 30)->nullable();
            $tabla->timestamps();

            $tabla->index(['guard', 'usuario_id', 'cerrada_at'], 'sesiones_acceso_usuario_index');
            $tabla->index('iniciada_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_acceso');
    }
};
