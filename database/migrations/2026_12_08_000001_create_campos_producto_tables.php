<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos de producto según el tipo de tienda (autorizado por el usuario el
     * 01/12/2026: dos tablas nuevas; campos propios solo en planes de pago).
     *
     * campos_producto: los campos que pide cada tienda a sus productos. Los de
     * origen "rubro" se crean solos con el tipo de tienda; los "propio" los
     * agrega el dueño, limitados por planes.limite_campos_propios. Borrado
     * lógico con el patrón "vigente" en la llave única.
     *
     * producto_especificaciones: el valor de cada campo en cada producto. Es
     * un atributo del producto, como su descripción: vaciarlo borra la fila.
     * El índice (tienda, campo, valor) deja listo el filtro de la vitrina.
     */
    public function up(): void
    {
        Schema::create('campos_producto', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('nombre', 60);
            $tabla->string('tipo', 10);
            $tabla->json('opciones')->nullable();
            $tabla->string('unidad', 15)->nullable();
            $tabla->string('ayuda', 150)->nullable();
            $tabla->string('origen', 10)->default('propio');
            $tabla->boolean('obligatorio')->default(false);
            $tabla->unsignedSmallInteger('orden')->default(0);
            $tabla->timestamps();
            $tabla->softDeletes();

            $tabla->unsignedTinyInteger('vigente')->nullable()->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['tienda_id', 'nombre', 'vigente'], 'campos_producto_tienda_nombre_vigente_unique');
        });

        Schema::create('producto_especificaciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->foreignId('campo_producto_id')->constrained('campos_producto')->restrictOnDelete();
            $tabla->string('valor', 255);
            $tabla->timestamps();

            $tabla->unique(['producto_id', 'campo_producto_id'], 'producto_especificaciones_producto_campo_unique');
            $tabla->index(['tienda_id', 'campo_producto_id', 'valor'], 'producto_especificaciones_filtro_index');
        });

        // Nulo es "sin límite". Gratis no agrega campos propios; Emprendedor, 10; Comercio, sin límite.
        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->unsignedSmallInteger('limite_campos_propios')->nullable()->default(0)->after('limite_empleados');
        });

        Plan::where('slug', 'emprendedor')->update(['limite_campos_propios' => 10]);
        Plan::where('slug', 'comercio')->update(['limite_campos_propios' => null]);
    }

    public function down(): void
    {
        Schema::table('planes', function (Blueprint $tabla) {
            $tabla->dropColumn('limite_campos_propios');
        });
        Schema::dropIfExists('producto_especificaciones');
        Schema::dropIfExists('campos_producto');
    }
};
