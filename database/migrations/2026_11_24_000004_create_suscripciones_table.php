<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suscripciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('plan_id')->constrained('planes')->restrictOnDelete();
            $tabla->string('estado', 20);
            $tabla->timestamp('inicia_en');
            $tabla->timestamp('vence_en')->nullable();
            $tabla->timestamp('cancelada_en')->nullable();
            $tabla->timestamps();

            $tabla->index(['tienda_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripciones');
    }
};
