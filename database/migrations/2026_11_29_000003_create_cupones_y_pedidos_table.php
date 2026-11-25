<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cupones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('codigo', 40);
            $tabla->string('tipo', 20);
            $tabla->decimal('valor', 12, 2)->default(0);
            $tabla->decimal('monto_minimo', 12, 2)->nullable();
            $tabla->timestamp('inicia_at')->nullable();
            $tabla->timestamp('termina_at')->nullable();
            $tabla->unsignedInteger('limite_usos')->nullable();
            $tabla->unsignedInteger('usos')->default(0);
            $tabla->unsignedInteger('limite_por_cliente')->nullable();
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'codigo']);
        });

        Schema::create('pedidos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->unsignedBigInteger('numero');
            $tabla->string('llave_idempotencia', 64);
            $tabla->string('estado', 20);
            $tabla->decimal('subtotal', 12, 2);
            $tabla->decimal('descuento', 12, 2)->default(0);
            $tabla->decimal('costo_envio', 12, 2)->default(0);
            $tabla->decimal('total', 12, 2);
            $tabla->foreignId('cupon_id')->nullable()->constrained('cupones')->restrictOnDelete();
            $tabla->decimal('comision_plataforma', 12, 2)->default(0);
            $tabla->string('metodo_entrega', 10);
            $tabla->foreignId('punto_retiro_id')->nullable()->constrained('puntos_retiro')->restrictOnDelete();
            $tabla->foreignId('departamento_id')->nullable()->constrained('departamentos')->restrictOnDelete();
            $tabla->foreignId('municipio_id')->nullable()->constrained('municipios')->restrictOnDelete();
            $tabla->string('direccion_entrega', 255)->nullable();
            $tabla->string('referencia_entrega', 255)->nullable();
            $tabla->string('nombre_facturacion', 120);
            $tabla->string('nit_facturacion', 13);
            $tabla->string('courier', 80)->nullable();
            $tabla->string('guia_envio', 80)->nullable();
            $tabla->text('notas')->nullable();
            $tabla->timestamp('stock_liberado_at')->nullable();
            $tabla->timestamps();
            $tabla->softDeletes();

            // Un número y una llave nunca se reutilizan, ni siquiera tras un borrado lógico.
            $tabla->unique(['tienda_id', 'numero']);
            $tabla->unique(['tienda_id', 'llave_idempotencia']);
            $tabla->index(['tienda_id', 'estado', 'created_at']);
        });

        // Precio, nombre y SKU son datos propios del renglón: el pedido sigue legible si el producto cambia o se borra.
        Schema::create('pedido_items', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('variante_id')->constrained('variantes')->restrictOnDelete();
            $tabla->string('nombre_producto', 150);
            $tabla->string('descripcion_variante', 150)->nullable();
            $tabla->string('sku', 64);
            $tabla->unsignedSmallInteger('cantidad');
            $tabla->decimal('precio_unitario', 12, 2);
            $tabla->decimal('subtotal', 12, 2);
            $tabla->unsignedSmallInteger('cantidad_devuelta')->default(0);
            $tabla->timestamps();
        });

        // Solo se inserta: es el seguimiento que ve el comprador y la bitácora de quién cambió qué.
        Schema::create('pedido_estados', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('estado_anterior', 20)->nullable();
            $tabla->string('estado_nuevo', 20);
            $tabla->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->string('nota', 500)->nullable();
            $tabla->timestamp('created_at')->useCurrent();
        });

        Schema::create('cupon_usos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('cupon_id')->constrained('cupones')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $tabla->timestamp('created_at')->useCurrent();

            $tabla->unique(['cupon_id', 'pedido_id']);
            $tabla->index(['cupon_id', 'cliente_id']);
        });

        Schema::table('carritos', function (Blueprint $tabla) {
            $tabla->foreign('pedido_id')->references('id')->on('pedidos')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('carritos', function (Blueprint $tabla) {
            $tabla->dropForeign(['pedido_id']);
        });
        Schema::dropIfExists('cupon_usos');
        Schema::dropIfExists('pedido_estados');
        Schema::dropIfExists('pedido_items');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('cupones');
    }
};
