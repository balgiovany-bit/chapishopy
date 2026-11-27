<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Centro de soporte y quejas (autorizado el 27/11/2026). Registros de
     * plataforma, como la auditoría: el equipo los ve todos; cada tienda solo
     * los suyos, por su relación y su policy. Nada se borra.
     */
    public function up(): void
    {
        Schema::create('solicitudes_soporte', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            // comercio: la abre el personal de la tienda; comprador: queja desde la vitrina.
            $tabla->string('origen', 20);
            $tabla->string('categoria', 30);
            $tabla->string('prioridad', 20)->default('normal');
            $tabla->string('estado', 30)->default('abierta');
            $tabla->string('asunto', 150);
            $tabla->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            $tabla->string('nombre_contacto', 120);
            $tabla->string('email_contacto', 255);
            $tabla->foreignId('pedido_id')->nullable()->constrained('pedidos')->restrictOnDelete();
            $tabla->foreignId('asignada_a')->nullable()->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->timestamp('ultima_actividad_at')->nullable();
            $tabla->timestamp('resuelta_at')->nullable();
            $tabla->timestamps();

            $tabla->index(['tienda_id', 'estado']);
            $tabla->index(['estado', 'prioridad']);
        });

        Schema::create('mensajes_soporte', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('solicitud_id')->constrained('solicitudes_soporte')->restrictOnDelete();
            // plataforma, comercio o comprador. El nombre se guarda: el mensaje no cambia si la persona cambia.
            $tabla->string('autor_tipo', 20);
            $tabla->unsignedBigInteger('autor_id')->nullable();
            $tabla->string('autor_nombre', 120);
            $tabla->text('cuerpo');
            // Nota interna del equipo: nunca la ven la tienda ni el comprador.
            $tabla->boolean('interno')->default(false);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes_soporte');
        Schema::dropIfExists('solicitudes_soporte');
    }
};
