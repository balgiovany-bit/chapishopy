<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comunicados de la plataforma a todas las tiendas (autorizados el
     * 27/11/2026). No son datos de ninguna tienda: sin tienda_id. Se retiran
     * con retirado_at, nunca se borran.
     */
    public function up(): void
    {
        Schema::create('comunicados', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('titulo', 120);
            $tabla->text('cuerpo');
            $tabla->string('tono', 20)->default('info');
            $tabla->timestamp('visible_desde');
            $tabla->timestamp('visible_hasta')->nullable();
            $tabla->foreignId('creado_por')->nullable()->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->timestamp('retirado_at')->nullable();
            $tabla->timestamps();

            $tabla->index(['visible_desde', 'visible_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicados');
    }
};
