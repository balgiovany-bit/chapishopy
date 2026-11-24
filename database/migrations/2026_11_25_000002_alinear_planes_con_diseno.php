<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** planes según el diseño v2: slug, límites por producto, empleados, comisión y orden. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->renameColumn('codigo', 'slug');
            $tabla->renameColumn('limite_variantes', 'limite_variantes_producto');
            $tabla->renameColumn('limite_usuarios', 'limite_empleados');
        });

        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->dropColumn('dias_prueba');
            $tabla->unsignedSmallInteger('limite_imagenes_producto')->nullable()->after('limite_variantes_producto');
            // Porcentaje informativo por venta; con credenciales por tienda el dinero no pasa por la plataforma.
            $tabla->decimal('comision_porcentaje', 5, 2)->default(0)->after('limite_empleados');
            $tabla->unsignedSmallInteger('orden')->default(0)->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->dropColumn(['limite_imagenes_producto', 'comision_porcentaje', 'orden']);
            $tabla->unsignedSmallInteger('dias_prueba')->default(0);
        });

        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->renameColumn('slug', 'codigo');
            $tabla->renameColumn('limite_variantes_producto', 'limite_variantes');
            $tabla->renameColumn('limite_empleados', 'limite_usuarios');
        });
    }
};
