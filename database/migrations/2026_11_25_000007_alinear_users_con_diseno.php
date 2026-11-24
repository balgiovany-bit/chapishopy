<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * users según el diseño v2: conserva "name" de Laravel, roles en minúsculas
 * (dueno, administrador, empleado) y trazabilidad de la invitación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('nombre', 'name');
            $tabla->renameColumn('dos_factores_confirmado_en', 'dos_factores_confirmado_at');
            $tabla->renameColumn('ultimo_acceso_en', 'ultimo_acceso_at');
        });

        Schema::table('users', function (Blueprint $tabla) {
            $tabla->string('rol', 20)->default('empleado')->change();
            $tabla->foreignId('invitado_por')->nullable()->after('activo')->constrained('users')->nullOnDelete();
            $tabla->timestamp('invitacion_aceptada_at')->nullable()->after('invitado_por');
        });

        foreach (['DUENO' => 'dueno', 'EMPLEADO' => 'empleado'] as $antes => $despues) {
            User::where('rol', $antes)->toBase()->update(['rol' => $despues]);
        }
    }

    public function down(): void
    {
        foreach (['dueno' => 'DUENO', 'empleado' => 'EMPLEADO', 'administrador' => 'EMPLEADO'] as $antes => $despues) {
            User::where('rol', $antes)->toBase()->update(['rol' => $despues]);
        }

        Schema::table('users', function (Blueprint $tabla) {
            $tabla->dropForeign(['invitado_por']);
            $tabla->dropColumn(['invitado_por', 'invitacion_aceptada_at']);
            $tabla->string('rol', 20)->default('EMPLEADO')->change();
        });

        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('name', 'nombre');
            $tabla->renameColumn('dos_factores_confirmado_at', 'dos_factores_confirmado_en');
            $tabla->renameColumn('ultimo_acceso_at', 'ultimo_acceso_en');
        });
    }
};
