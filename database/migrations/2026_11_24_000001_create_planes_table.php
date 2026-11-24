<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique();
            $tabla->string('nombre', 60);
            $tabla->string('descripcion', 255)->nullable();
            $tabla->decimal('precio_mensual', 12, 2);
            // null significa sin límite.
            $tabla->unsignedInteger('limite_productos')->nullable();
            $tabla->unsignedInteger('limite_variantes')->nullable();
            $tabla->unsignedSmallInteger('limite_usuarios')->nullable();
            $tabla->unsignedSmallInteger('dias_prueba')->default(0);
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planes');
    }
};
