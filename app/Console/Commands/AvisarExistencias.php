<?php

namespace App\Console\Commands;

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Vitrina\ServicioAvisosExistencia;
use Illuminate\Console\Command;

/**
 * «Avísame cuando haya»: recorre tienda por tienda, dentro de su ámbito, y
 * encola el correo de cada aviso pendiente cuya variante ya tiene stock. Una
 * tienda suspendida u oculta no avisa: sus avisos esperan a que vuelva.
 */
class AvisarExistencias extends Command
{
    protected $signature = 'inventario:avisar-existencias';

    protected $description = 'Avisa por correo a los compradores que lo pidieron que un producto agotado volvió a tener existencias';

    public function handle(ContextoTienda $contexto, ServicioAvisosExistencia $avisos): int
    {
        $encolados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $avisos, &$encolados) {
            if ($tienda->estaSuspendida() || ! $tienda->esPublica()) {
                return;
            }

            $encolados += $contexto->ejecutarEn($tienda, fn () => $avisos->avisarDisponibles());
        });

        $this->info("Avisos de existencias encolados: {$encolados}.");

        return self::SUCCESS;
    }
}
