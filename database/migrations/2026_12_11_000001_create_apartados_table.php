<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Apartados (autorizados por el usuario el 02/12/2026): productos que no
     * se compran en línea, como armas y municiones. El comprador aparta
     * unidades en una sucursal (punto de retiro), el stock queda reservado
     * hasta que la tienda lo entrega o el apartado vence, y se paga en la
     * tienda. Nada se borra: el apartado cambia de estado.
     *
     * - productos.solo_apartado: el dueño lo marca; no entra al carrito.
     * - puntos_retiro.latitud/longitud: para mostrar las sucursales en el mapa.
     * - apartados: nombre, SKU y precio se congelan, como en los pedidos.
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->boolean('solo_apartado')->default(false)->after('destacado');
        });

        Schema::table('puntos_retiro', function (Blueprint $tabla) {
            $tabla->decimal('latitud', 9, 6)->nullable()->after('direccion');
            $tabla->decimal('longitud', 9, 6)->nullable()->after('latitud');
        });

        Schema::create('apartados', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->unsignedInteger('numero');
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->foreignId('variante_id')->constrained('variantes')->restrictOnDelete();
            $tabla->foreignId('punto_retiro_id')->constrained('puntos_retiro')->restrictOnDelete();
            $tabla->string('nombre_producto', 150);
            $tabla->string('descripcion_variante', 150)->nullable();
            $tabla->string('sku', 64)->nullable();
            $tabla->decimal('precio_unitario', 12, 2);
            $tabla->unsignedSmallInteger('cantidad');
            $tabla->string('estado', 20);
            $tabla->dateTime('vence_at');
            $tabla->dateTime('cerrado_at')->nullable();
            $tabla->uuid('llave_idempotencia');
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'numero']);
            $tabla->unique(['tienda_id', 'llave_idempotencia']);
            // La tarea que vence apartados y la lista del panel filtran por estado y fecha.
            $tabla->index(['tienda_id', 'estado', 'vence_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apartados');
        Schema::table('puntos_retiro', fn (Blueprint $tabla) => $tabla->dropColumn(['latitud', 'longitud']));
        Schema::table('productos', fn (Blueprint $tabla) => $tabla->dropColumn('solo_apartado'));
    }
};
