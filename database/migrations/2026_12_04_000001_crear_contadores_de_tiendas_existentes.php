<?php

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\ServicioContadores;
use Illuminate\Database\Migrations\Migration;

/**
 * Migración de datos: las tiendas creadas antes de que los contadores nacieran
 * con la tienda reciben los suyos ahora, sin tocar los que ya existen. Así su
 * primer pedido, devolución o documento no compite por insertar la fila.
 * Recorre tienda por tienda dentro de su ámbito.
 */
return new class extends Migration
{
    public function up(): void
    {
        $contexto = app(ContextoTienda::class);
        $contadores = app(ServicioContadores::class);

        Tienda::orderBy('id')->each(fn (Tienda $tienda) => $contexto->ejecutarEn($tienda, fn () => $contadores->asegurar()));
    }

    public function down(): void
    {
        // Los contadores guardan numeración en uso: no se borran.
    }
};
