<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solo se inserta: nunca se actualiza ni se borra un registro de auditoría.
        Schema::create('registros_auditoria', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->nullable()->constrained('tiendas')->restrictOnDelete();
            $tabla->string('evento', 60)->index();
            $tabla->string('guard', 20)->nullable();
            $tabla->unsignedBigInteger('actor_id')->nullable();
            $tabla->foreignId('administrador_plataforma_id')->nullable()->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->foreignId('impersonacion_id')->nullable()->constrained('impersonaciones')->restrictOnDelete();
            $tabla->string('sujeto_tipo', 100)->nullable();
            $tabla->unsignedBigInteger('sujeto_id')->nullable();
            $tabla->json('datos')->nullable();
            $tabla->string('ip', 45)->nullable();
            $tabla->string('user_agent', 255)->nullable();
            $tabla->timestamp('created_at')->useCurrent();

            $tabla->index(['tienda_id', 'created_at']);
            $tabla->index(['sujeto_tipo', 'sujeto_id']);
            $tabla->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_auditoria');
    }
};
