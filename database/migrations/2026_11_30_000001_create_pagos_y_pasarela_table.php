<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Llave secreta y secreto del webhook van cifrados con una llave propia (config/pasarela.php).
        Schema::create('credenciales_pasarela', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('proveedor', 30);
            $tabla->string('llave_publica', 255)->nullable();
            $tabla->text('llave_secreta');
            $tabla->text('secreto_webhook');
            // Últimos cuatro caracteres de la llave secreta: lo único que el panel muestra.
            $tabla->char('llave_secreta_final', 4);
            // "{tienda_id}.{aleatorio}": identifica la tienda del webhook; no autentica.
            $tabla->string('token_webhook', 80)->unique();
            $tabla->string('modo', 12)->default('prueba');
            $tabla->timestamp('verificada_at')->nullable();
            $tabla->boolean('activa')->default(false);
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'proveedor']);
        });

        Schema::create('pagos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('metodo', 20);
            $tabla->string('estado', 20)->default('pendiente');
            $tabla->decimal('monto', 12, 2);
            $tabla->char('moneda', 3)->default('GTQ');
            $tabla->string('proveedor', 30)->nullable();
            $tabla->string('referencia_externa', 120)->nullable();
            // Respuesta de la pasarela ya depurada: nunca firmas, tokens ni datos de tarjeta.
            $tabla->json('payload')->nullable();
            $tabla->timestamp('confirmado_at')->nullable();
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'referencia_externa']);
            $tabla->index(['tienda_id', 'metodo', 'estado']);
        });

        Schema::create('comprobantes_transferencia', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pago_id')->constrained('pagos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('public_id', 255);
            $tabla->foreignId('validado_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->timestamp('validado_at')->nullable();
            $tabla->string('rechazado_motivo', 255)->nullable();
            $tabla->timestamps();
        });

        Schema::create('webhook_eventos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('proveedor', 30);
            // Nulo cuando la firma no es válida: un mensaje sin firma correcta no "gasta" el id del evento real.
            $tabla->string('evento_externo_id', 120)->nullable();
            $tabla->string('tipo', 60)->nullable();
            $tabla->json('payload')->nullable();
            $tabla->boolean('firma_valida')->default(false);
            $tabla->timestamp('procesado_at')->nullable();
            $tabla->string('error', 255)->nullable();
            $tabla->timestamps();

            // Un evento entregado dos veces se procesa una.
            $tabla->unique(['tienda_id', 'proveedor', 'evento_externo_id'], 'webhook_eventos_evento_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_eventos');
        Schema::dropIfExists('comprobantes_transferencia');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('credenciales_pasarela');
    }
};
