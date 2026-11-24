<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uno a uno con tiendas. Nada de lo que el comercio elige aquí se interpreta como código.
        Schema::create('tienda_apariencia', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->unique()->constrained('tiendas')->restrictOnDelete();
            $tabla->string('logo_public_id', 255)->nullable();
            $tabla->string('banner_public_id', 255)->nullable();
            $tabla->char('color_primario', 7)->default('#17644E');
            $tabla->char('color_secundario', 7)->default('#FBB324');
            $tabla->string('plantilla', 20)->default('clasica');
            $tabla->boolean('mostrar_marca_plataforma')->default(true);
            $tabla->timestamps();
        });

        Schema::create('tienda_configuraciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('clave', 60);
            $tabla->text('valor')->nullable();
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tienda_configuraciones');
        Schema::dropIfExists('tienda_apariencia');
    }
};
