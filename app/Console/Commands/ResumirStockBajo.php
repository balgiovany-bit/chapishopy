<?php

namespace App\Console\Commands;

use App\Enums\TipoCorreo;
use App\Jobs\EnviarCorreoDeTienda;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioAvisoStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Resumen diario de poco stock al dueño de cada tienda que lo pidió en «Mi
 * tienda». Recorre tienda por tienda dentro de su ámbito y encola un correo
 * solo si hay algo que contar. Una sola vez por tienda y día, aunque la tarea
 * corra dos veces: lo garantiza Cache::add, que es atómico.
 */
class ResumirStockBajo extends Command
{
    protected $signature = 'inventario:resumen-stock-bajo';

    protected $description = 'Envía al dueño que lo pidió el resumen diario de productos con poco stock';

    public function handle(ContextoTienda $contexto, ServicioAvisoStock $avisoStock): int
    {
        $hoy = now()->setTimezone((string) config('app.zona_horaria_visual'))->format('Y-m-d');
        $encolados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $avisoStock, $hoy, &$encolados) {
            if ($tienda->estaSuspendida()) {
                return;
            }

            $contexto->ejecutarEn($tienda, function () use ($tienda, $avisoStock, $hoy, &$encolados) {
                if (! $avisoStock->ajustes()['correo'] || $avisoStock->conPocoStock(1)->isEmpty()) {
                    return;
                }
                if (! Cache::add("inventario:resumen-stock-bajo:{$tienda->id}:{$hoy}", true, now()->addDays(2))) {
                    return;
                }

                EnviarCorreoDeTienda::dispatch($tienda->id, TipoCorreo::ResumenStockBajo, $tienda->id);
                $encolados++;
            });
        });

        $this->info("Resúmenes de poco stock encolados: {$encolados}.");

        return self::SUCCESS;
    }
}
