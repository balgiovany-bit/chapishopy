<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo nacional compartido: sin tienda_id.
        Schema::create('departamentos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 60);
            $tabla->char('codigo', 2)->unique();
            $tabla->timestamps();
        });

        Schema::create('municipios', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('departamento_id')->constrained('departamentos')->restrictOnDelete();
            $tabla->string('nombre', 80);
            // Código INE de cuatro dígitos; pendiente de cargar desde fuente oficial.
            $tabla->char('codigo', 4)->nullable()->unique();
            $tabla->timestamps();

            $tabla->unique(['departamento_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('municipios');
        Schema::dropIfExists('departamentos');
    }
};
