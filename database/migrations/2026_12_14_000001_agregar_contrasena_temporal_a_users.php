<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rescate de cuenta por el superadministrador (decisión del usuario,
     * 02/12/2026): pone una contraseña temporal que el dueño o empleado debe
     * cambiar al entrar. Mientras la columna tenga fecha, el panel solo le deja
     * configurar el doble factor y cambiar la contraseña. Nula = contraseña propia.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->timestamp('contrasena_temporal_at')->nullable()->after('invitacion_aceptada_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $tabla) => $tabla->dropColumn('contrasena_temporal_at'));
    }
};
