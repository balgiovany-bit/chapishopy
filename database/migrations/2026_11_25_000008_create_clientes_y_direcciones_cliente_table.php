<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guard "cliente". Una cuenta por tienda: la misma persona puede ser cliente de dos.
        Schema::create('clientes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('nombre', 120);
            $tabla->string('email');
            $tabla->string('password');
            $tabla->string('telefono', 20)->nullable();
            $tabla->string('nit', 13)->nullable();
            $tabla->timestamp('email_verified_at')->nullable();
            $tabla->boolean('acepta_marketing')->default(false);
            $tabla->rememberToken();
            $tabla->timestamps();

            $tabla->unique(['tienda_id', 'email']);
        });

        Schema::create('direcciones_cliente', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->string('nombre_contacto', 120);
            $tabla->string('telefono', 20);
            $tabla->foreignId('departamento_id')->constrained('departamentos')->restrictOnDelete();
            $tabla->foreignId('municipio_id')->constrained('municipios')->restrictOnDelete();
            $tabla->string('direccion', 255);
            // En Guatemala la dirección formal muchas veces no basta para entregar.
            $tabla->string('referencia', 500)->nullable();
            $tabla->boolean('es_principal')->default(false);
            $tabla->timestamps();

            $tabla->index(['tienda_id', 'cliente_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direcciones_cliente');
        Schema::dropIfExists('clientes');
    }
};
