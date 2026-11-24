<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * registros_auditoria pasa a llamarse auditoria, como en el diseño v2:
 * actor_tipo, recurso_tipo/recurso_id y administrador_real_id, que solo se
 * llena cuando la acción ocurrió bajo impersonación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_auditoria', function (Blueprint $tabla) {
            $tabla->dropForeign(['administrador_plataforma_id']);
        });

        Schema::rename('registros_auditoria', 'auditoria');

        Schema::table('auditoria', function (Blueprint $tabla) {
            $tabla->renameColumn('guard', 'actor_tipo');
            $tabla->renameColumn('administrador_plataforma_id', 'administrador_real_id');
            $tabla->renameColumn('sujeto_tipo', 'recurso_tipo');
            $tabla->renameColumn('sujeto_id', 'recurso_id');
        });

        Schema::table('auditoria', function (Blueprint $tabla) {
            $tabla->foreign('administrador_real_id')->references('id')->on('administradores_plataforma')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('auditoria', function (Blueprint $tabla) {
            $tabla->dropForeign(['administrador_real_id']);
        });

        Schema::table('auditoria', function (Blueprint $tabla) {
            $tabla->renameColumn('actor_tipo', 'guard');
            $tabla->renameColumn('administrador_real_id', 'administrador_plataforma_id');
            $tabla->renameColumn('recurso_tipo', 'sujeto_tipo');
            $tabla->renameColumn('recurso_id', 'sujeto_id');
        });

        Schema::rename('auditoria', 'registros_auditoria');

        Schema::table('registros_auditoria', function (Blueprint $tabla) {
            $tabla->foreign('administrador_plataforma_id')->references('id')->on('administradores_plataforma')->restrictOnDelete();
        });
    }
};
