<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ingreso del comprador con Google (autorizado el 27/11/2026). El
     * identificador de la cuenta de Google es único dentro de cada tienda: la
     * misma persona es un cliente distinto en cada comercio, como el correo.
     */
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->string('google_id', 64)->nullable()->after('email');
            $tabla->unique(['tienda_id', 'google_id'], 'clientes_tienda_google_unique');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $tabla) {
            $tabla->dropUnique('clientes_tienda_google_unique');
            $tabla->dropColumn('google_id');
        });
    }
};
