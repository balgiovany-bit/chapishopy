<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Talla, Color, Material. Máximo tres por producto (lo impone el servicio).
        Schema::create('opciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('nombre', 40);
            $tabla->unsignedTinyInteger('orden')->default(0);
            $tabla->timestamps();

            $tabla->unique(['producto_id', 'nombre']);
        });

        Schema::create('valores_opcion', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('opcion_id')->constrained('opciones')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('valor', 60);
            $tabla->unsignedSmallInteger('orden')->default(0);
            $tabla->timestamps();

            $tabla->unique(['opcion_id', 'valor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valores_opcion');
        Schema::dropIfExists('opciones');
    }
};
