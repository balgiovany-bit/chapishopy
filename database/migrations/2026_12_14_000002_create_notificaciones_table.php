<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campanita del panel y de la plataforma (aprobado por el usuario el
     * 02/12/2026): la tabla estándar de notificaciones de Laravel, con el
     * nombre en español. Las columnas las impone el canal "database" del
     * framework, por eso quedan en inglés. Cada aviso es de su destinatario
     * (User o AdministradorPlataforma) y solo se consulta por esa relación.
     */
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $tabla) {
            $tabla->uuid('id')->primary();
            $tabla->string('type');
            $tabla->morphs('notifiable');
            $tabla->text('data');
            $tabla->timestamp('read_at')->nullable();
            $tabla->timestamps();

            // La campanita cuenta las no leídas del destinatario en cada pantalla.
            $tabla->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
