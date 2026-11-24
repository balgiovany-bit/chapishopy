<?php

use App\Models\Tienda;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * tiendas según el diseño v2: datos fiscales, ubicación, moneda y estados en
 * minúsculas (borrador, activa, suspendida).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->renameColumn('correo_contacto', 'email');
        });

        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->string('nit', 13)->nullable()->after('slug');
            $tabla->string('regimen_fiscal', 25)->default('general')->after('nit');
            $tabla->string('direccion', 255)->nullable()->after('email');
            $tabla->foreignId('departamento_id')->nullable()->after('direccion')->constrained('departamentos')->restrictOnDelete();
            $tabla->foreignId('municipio_id')->nullable()->after('departamento_id')->constrained('municipios')->restrictOnDelete();
            $tabla->char('moneda', 3)->default('GTQ')->after('estado');
            $tabla->string('estado', 20)->default('borrador')->change();
        });

        // Los valores existentes pasan a minúsculas, como en el diseño.
        foreach (['ACTIVA' => 'activa', 'SUSPENDIDA' => 'suspendida'] as $antes => $despues) {
            Tienda::withTrashed()->where('estado', $antes)->toBase()->update(['estado' => $despues]);
        }
    }

    public function down(): void
    {
        foreach (['activa' => 'ACTIVA', 'suspendida' => 'SUSPENDIDA', 'borrador' => 'ACTIVA'] as $antes => $despues) {
            Tienda::withTrashed()->where('estado', $antes)->toBase()->update(['estado' => $despues]);
        }

        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->dropForeign(['departamento_id']);
            $tabla->dropForeign(['municipio_id']);
            $tabla->dropColumn(['nit', 'regimen_fiscal', 'direccion', 'departamento_id', 'municipio_id', 'moneda']);
            $tabla->string('estado', 20)->default('ACTIVA')->change();
        });

        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->renameColumn('email', 'correo_contacto');
        });
    }
};
