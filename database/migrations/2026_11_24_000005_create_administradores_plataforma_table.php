<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla propia del guard "plataforma". Nunca se unifica con users.
        Schema::create('administradores_plataforma', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 120);
            $tabla->string('email')->unique();
            $tabla->string('password');
            $tabla->boolean('activo')->default(true);
            $tabla->rememberToken();
            $tabla->text('dos_factores_secreto')->nullable();
            $tabla->text('dos_factores_codigos_recuperacion')->nullable();
            $tabla->timestamp('dos_factores_confirmado_en')->nullable();
            $tabla->unsignedBigInteger('dos_factores_ultimo_paso')->nullable();
            $tabla->timestamp('ultimo_acceso_en')->nullable();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administradores_plataforma');
    }
};
