<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roles del equipo de plataforma (autorizado el 27/11/2026). Los
     * administradores que ya existen quedan como superadministradores, que es
     * lo que eran: hasta hoy había un solo tipo.
     */
    public function up(): void
    {
        Schema::table('administradores_plataforma', function (Blueprint $tabla) {
            $tabla->string('rol', 20)->default('superadministrador')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('administradores_plataforma', function (Blueprint $tabla) {
            $tabla->dropColumn('rol');
        });
    }
};
