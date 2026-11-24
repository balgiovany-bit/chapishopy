<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nombres del diseño v2: administrador_id y fechas con sufijo _at. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administradores_plataforma', function (Blueprint $tabla) {
            $tabla->renameColumn('dos_factores_confirmado_en', 'dos_factores_confirmado_at');
            $tabla->renameColumn('ultimo_acceso_en', 'ultimo_acceso_at');
        });

        Schema::table('impersonaciones', function (Blueprint $tabla) {
            $tabla->dropForeign(['administrador_plataforma_id']);
        });

        Schema::table('impersonaciones', function (Blueprint $tabla) {
            $tabla->renameColumn('administrador_plataforma_id', 'administrador_id');
            $tabla->renameColumn('inicia_en', 'iniciada_at');
            $tabla->renameColumn('expira_en', 'expira_at');
            $tabla->renameColumn('finalizada_en', 'terminada_at');
        });

        Schema::table('impersonaciones', function (Blueprint $tabla) {
            $tabla->foreign('administrador_id')->references('id')->on('administradores_plataforma')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('impersonaciones', function (Blueprint $tabla) {
            $tabla->dropForeign(['administrador_id']);
        });

        Schema::table('impersonaciones', function (Blueprint $tabla) {
            $tabla->renameColumn('administrador_id', 'administrador_plataforma_id');
            $tabla->renameColumn('iniciada_at', 'inicia_en');
            $tabla->renameColumn('expira_at', 'expira_en');
            $tabla->renameColumn('terminada_at', 'finalizada_en');
        });

        Schema::table('impersonaciones', function (Blueprint $tabla) {
            $tabla->foreign('administrador_plataforma_id')->references('id')->on('administradores_plataforma')->restrictOnDelete();
        });

        Schema::table('administradores_plataforma', function (Blueprint $tabla) {
            $tabla->renameColumn('dos_factores_confirmado_at', 'dos_factores_confirmado_en');
            $tabla->renameColumn('ultimo_acceso_at', 'ultimo_acceso_en');
        });
    }
};
