<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifas_envio', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('departamento_id')->constrained('departamentos')->restrictOnDelete();
            // Nulo: la tarifa aplica a todo el departamento.
            $tabla->foreignId('municipio_id')->nullable()->constrained('municipios')->restrictOnDelete();
            $tabla->decimal('costo', 12, 2);
            $tabla->unsignedSmallInteger('dias_estimados')->nullable();
            $tabla->decimal('monto_envio_gratis', 12, 2)->nullable();
            $tabla->boolean('activa')->default(true);
            $tabla->timestamps();

            // En MySQL dos NULL no chocan en un índice único: sin esta columna, un
            // departamento podría tener dos tarifas "para todo el departamento".
            $tabla->unsignedBigInteger('municipio_clave')->storedAs('IFNULL(municipio_id, 0)');
            $tabla->unique(['tienda_id', 'departamento_id', 'municipio_clave'], 'tarifas_envio_zona_unique');
        });

        Schema::create('puntos_retiro', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('nombre', 120);
            $tabla->foreignId('departamento_id')->constrained('departamentos')->restrictOnDelete();
            $tabla->foreignId('municipio_id')->constrained('municipios')->restrictOnDelete();
            $tabla->string('direccion', 255);
            $tabla->string('horario', 160)->nullable();
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();

            $tabla->index(['tienda_id', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puntos_retiro');
        Schema::dropIfExists('tarifas_envio');
    }
};
