<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El stock vive aquí y solo aquí. UNSIGNED: la base rechaza un stock negativo.
        Schema::create('variantes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('sku', 64);
            $tabla->decimal('precio', 12, 2);
            $tabla->decimal('precio_comparacion', 12, 2)->nullable();
            $tabla->unsignedInteger('stock')->default(0);
            $tabla->unsignedInteger('peso_gramos')->nullable();
            $tabla->string('imagen_public_id', 255)->nullable();
            // Ids de los valores ordenados y unidos ("12-47"); vacía en la variante única.
            $tabla->string('huella', 100)->default('');
            $tabla->boolean('activa')->default(true);
            $tabla->timestamps();
            $tabla->softDeletes();

            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['tienda_id', 'sku', 'vigente'], 'variantes_tienda_sku_vigente_unique');
            // Lo que impide dos variantes con la misma combinación.
            $tabla->unique(['producto_id', 'huella', 'vigente'], 'variantes_producto_huella_vigente_unique');
        });

        Schema::create('variante_valores', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('variante_id')->constrained('variantes')->restrictOnDelete();
            $tabla->foreignId('valor_opcion_id')->constrained('valores_opcion')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();

            $tabla->unique(['variante_id', 'valor_opcion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variante_valores');
        Schema::dropIfExists('variantes');
    }
};
