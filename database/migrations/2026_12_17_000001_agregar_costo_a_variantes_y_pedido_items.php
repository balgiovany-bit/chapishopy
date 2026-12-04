<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Costo de compra (decisión del usuario, 03/12/2026): con él, las
     * estadísticas dan el inventario a costo y la ganancia. Nulo es «sin costo
     * registrado», no cero. En el renglón del pedido se congela, como el
     * precio: la ganancia de una venta no cambia si después cambia el costo.
     * Es un dato interno de la tienda: nunca sale a la vitrina.
     */
    public function up(): void
    {
        Schema::table('variantes', function (Blueprint $tabla) {
            $tabla->decimal('costo', 12, 2)->nullable()->after('precio_comparacion');
        });
        Schema::table('pedido_items', function (Blueprint $tabla) {
            $tabla->decimal('costo_unitario', 12, 2)->nullable()->after('precio_unitario');
        });
    }

    public function down(): void
    {
        Schema::table('pedido_items', fn (Blueprint $tabla) => $tabla->dropColumn('costo_unitario'));
        Schema::table('variantes', fn (Blueprint $tabla) => $tabla->dropColumn('costo'));
    }
};
