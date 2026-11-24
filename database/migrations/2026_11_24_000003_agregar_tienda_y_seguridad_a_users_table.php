<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('name', 'nombre');
        });

        Schema::table('users', function (Blueprint $tabla) {
            $tabla->foreignId('tienda_id')->after('id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('rol', 20)->after('password')->default('EMPLEADO');
            $tabla->boolean('activo')->after('rol')->default(true);
            $tabla->text('dos_factores_secreto')->nullable()->after('remember_token');
            $tabla->text('dos_factores_codigos_recuperacion')->nullable()->after('dos_factores_secreto');
            $tabla->timestamp('dos_factores_confirmado_en')->nullable()->after('dos_factores_codigos_recuperacion');
            $tabla->unsignedBigInteger('dos_factores_ultimo_paso')->nullable()->after('dos_factores_confirmado_en');
            $tabla->timestamp('ultimo_acceso_en')->nullable()->after('dos_factores_ultimo_paso');

            $tabla->index(['tienda_id', 'rol']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->dropForeign(['tienda_id']);
            $tabla->dropIndex(['tienda_id', 'rol']);
            $tabla->dropColumn([
                'tienda_id', 'rol', 'activo', 'dos_factores_secreto', 'dos_factores_codigos_recuperacion',
                'dos_factores_confirmado_en', 'dos_factores_ultimo_paso', 'ultimo_acceso_en',
            ]);
        });

        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('nombre', 'name');
        });
    }
};
