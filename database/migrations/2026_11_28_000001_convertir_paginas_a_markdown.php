<?php

use App\Models\Pagina;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ConversorHtmlMarkdown;
use Illuminate\Database\Migrations\Migration;

/**
 * Las páginas pasan de HTML saneado a Markdown (decisión del responsable: se
 * elimina la clase de problema en lugar de defenderse de ella). El HTML que
 * guardaba el saneador anterior solo podía traer su lista blanca, así que la
 * conversión es acotada. Sin cambios de esquema.
 *
 * Va tienda por tienda dentro de su contexto, con Eloquent: el ámbito sigue
 * aplicándose y no hay SQL crudo. Incluye las páginas borradas lógicamente.
 */
return new class extends Migration
{
    public function up(): void
    {
        $conversor = new ConversorHtmlMarkdown;
        $contexto = app(ContextoTienda::class);

        Tienda::withTrashed()->orderBy('id')->each(function (Tienda $tienda) use ($conversor, $contexto) {
            $contexto->ejecutarEn($tienda, function () use ($conversor) {
                Pagina::withTrashed()->orderBy('id')->each(function (Pagina $pagina) use ($conversor) {
                    if (preg_match('/<\/?[a-z][^>]*>/i', $pagina->contenido) !== 1) {
                        return;
                    }

                    $pagina->contenido = $conversor->convertir($pagina->contenido);
                    // La fecha de edición es del comercio; una conversión técnica no la cambia.
                    Pagina::withoutTimestamps(fn () => $pagina->save());
                });
            });
        });
    }

    /** No se vuelve al HTML: el saneador que lo producía ya no existe. */
    public function down(): void {}
};
