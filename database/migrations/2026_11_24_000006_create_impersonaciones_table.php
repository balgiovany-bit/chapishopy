<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impersonaciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('administrador_plataforma_id')->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $tabla->string('motivo', 500);
            $tabla->string('ip', 45)->nullable();
            $tabla->string('user_agent', 255)->nullable();
            $tabla->timestamp('inicia_en');
            $tabla->timestamp('expira_en');
            $tabla->timestamp('finalizada_en')->nullable();
            $tabla->string('motivo_fin', 40)->nullable();
            $tabla->timestamps();

            $tabla->index(['tienda_id', 'inicia_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonaciones');
    }
};
