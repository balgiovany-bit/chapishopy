<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubicación por mapa (autorizada por el usuario el 02/12/2026): el dueño
     * marca dónde está su tienda y el comprador dónde le entregan. Seis
     * decimales son unos 11 cm. La del pedido se copia al comprar, como los
     * precios: cambiar después la dirección guardada no mueve un pedido hecho.
     * Todas opcionales.
     */
    public function up(): void
    {
        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->decimal('latitud', 9, 6)->nullable()->after('municipio_id');
            $tabla->decimal('longitud', 9, 6)->nullable()->after('latitud');
        });

        Schema::table('direcciones_cliente', function (Blueprint $tabla) {
            $tabla->decimal('latitud', 9, 6)->nullable()->after('referencia');
            $tabla->decimal('longitud', 9, 6)->nullable()->after('latitud');
        });

        Schema::table('pedidos', function (Blueprint $tabla) {
            $tabla->decimal('latitud_entrega', 9, 6)->nullable()->after('referencia_entrega');
            $tabla->decimal('longitud_entrega', 9, 6)->nullable()->after('latitud_entrega');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', fn (Blueprint $tabla) => $tabla->dropColumn(['latitud_entrega', 'longitud_entrega']));
        Schema::table('direcciones_cliente', fn (Blueprint $tabla) => $tabla->dropColumn(['latitud', 'longitud']));
        Schema::table('tiendas', fn (Blueprint $tabla) => $tabla->dropColumn(['latitud', 'longitud']));
    }
};
