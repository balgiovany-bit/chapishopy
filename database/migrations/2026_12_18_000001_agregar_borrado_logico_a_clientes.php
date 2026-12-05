<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Cerrar mi cuenta» del comprador (hueco 8 del flujo, decisión del usuario
 * del 05/12/2026): borrado lógico de clientes. Como en las demás tablas con
 * borrado lógico, la llave única lleva `vigente` (1 si no está borrada, NULL
 * si lo está): UNIQUE(tienda_id, email, deleted_at) dejaría pasar dos cuentas
 * vivas con el mismo correo, porque en MySQL dos NULL no chocan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->softDeletes();
            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
        });

        // La nueva llave empieza por tienda_id: sigue sirviendo a su llave foránea al quitar la anterior.
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->unique(['tienda_id', 'email', 'vigente'], 'clientes_tienda_email_vigente_unique');
        });
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->dropUnique(['tienda_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->unique(['tienda_id', 'email']);
        });
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->dropUnique('clientes_tienda_email_vigente_unique');
            $tabla->dropColumn('vigente');
            $tabla->dropSoftDeletes();
        });
    }
};
