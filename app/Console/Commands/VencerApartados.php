<?php

namespace App\Console\Commands;

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pedidos\ServicioApartados;
use Illuminate\Console\Command;
use Throwable;

/**
 * Vence los apartados que nadie recogió a tiempo y devuelve su stock (una sola
 * vez: el cierre es condicional). Recorre tienda por tienda dentro de su
 * ámbito: no hay consulta sin tienda.
 */
class VencerApartados extends Command
{
    protected $signature = 'apartados:vencer';

    protected $description = 'Vence los apartados no recogidos y devuelve su stock';

    public function handle(ContextoTienda $contexto, ServicioApartados $apartados): int
    {
        $vencidos = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $apartados, &$vencidos) {
            try {
                $vencidos += $contexto->ejecutarEn($tienda, fn () => $apartados->vencerVencidos());
            } catch (Throwable $error) {
                report($error);
            }
        });

        $this->info("Apartados vencidos: {$vencidos}.");

        return self::SUCCESS;
    }
}
