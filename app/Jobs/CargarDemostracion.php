<?php

namespace App\Jobs;

use App\Models\AdministradorPlataforma;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Carga las tiendas de demostración fuera de la petición: son decenas de
 * fotos y pedidos. Único en la cola, para que dos clics no carguen dos veces;
 * y aunque corriera dos veces, el servicio salta las que ya existen.
 */
class CargarDemostracion implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public int $timeout = 900;

    public int $uniqueFor = 1800;

    public function __construct(public readonly ?int $administradorId = null) {}

    public function handle(ServicioDemostracion $demostracion): void
    {
        $demostracion->cargar($this->administradorId ? AdministradorPlataforma::find($this->administradorId) : null);
    }
}
