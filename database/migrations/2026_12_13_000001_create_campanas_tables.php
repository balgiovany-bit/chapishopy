<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campañas por correo (aprobado por el usuario el 02/12/2026: dos tablas
     * nuevas). Las escriben el dueño y el administrador y se envían solo a los
     * compradores que aceptaron promociones y confirmaron su correo.
     *
     * campanas: el correo que escribe la tienda. Texto plano (se imprime
     * escapado), con un botón opcional a la portada, a los productos o a una
     * categoría de la tienda. Una vez enviada no se edita. Borrado lógico.
     *
     * campana_envios: un renglón por destinatario, con el correo congelado al
     * enviar. La llave única (campana, cliente) es lo que garantiza que nadie
     * reciba dos veces la misma campaña, aunque el trabajo se reintente.
     */
    public function up(): void
    {
        Schema::create('campanas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('asunto', 150);
            $tabla->string('titulo', 120);
            $tabla->text('mensaje');
            $tabla->string('boton_texto', 40)->nullable();
            $tabla->string('boton_destino', 10)->default('portada');
            $tabla->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $tabla->string('estado', 10)->default('borrador');
            $tabla->foreignId('creada_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->foreignId('enviada_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->timestamp('enviada_at')->nullable();
            $tabla->timestamp('terminada_at')->nullable();
            $tabla->timestamps();
            $tabla->softDeletes();

            $tabla->index(['tienda_id', 'estado'], 'campanas_tienda_estado_index');
            $tabla->index(['tienda_id', 'enviada_at'], 'campanas_tienda_enviada_index');
        });

        Schema::create('campana_envios', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('campana_id')->constrained('campanas')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->string('email', 255);
            $tabla->string('estado', 10)->default('pendiente');
            $tabla->timestamp('enviado_at')->nullable();
            $tabla->timestamps();

            $tabla->unique(['campana_id', 'cliente_id'], 'campana_envios_campana_cliente_unique');
            $tabla->index(['campana_id', 'estado'], 'campana_envios_campana_estado_index');
        });

        // Función de plan: los planes de pago con lista la reciben; el gratuito no (los de lista nula ya tienen todas).
        Plan::query()->whereNotNull('funciones')->where('precio_mensual', '>', 0)->get()->each(function (Plan $plan) {
            $plan->funciones = array_values(array_unique([...$plan->funciones, 'campanas_correo']));
            $plan->save();
        });
    }

    public function down(): void
    {
        Plan::query()->whereNotNull('funciones')->get()->each(function (Plan $plan) {
            $plan->funciones = array_values(array_diff($plan->funciones, ['campanas_correo']));
            $plan->save();
        });
        Schema::dropIfExists('campana_envios');
        Schema::dropIfExists('campanas');
    }
};
