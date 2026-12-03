<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\VisibilidadDemostracionRequest;
use App\Jobs\CargarDemostracion;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** El botón flotante de la demostración: cargar una vez, mostrar u ocultar. */
class DemostracionController extends Controller
{
    public function __construct(private readonly ServicioDemostracion $demostracion) {}

    public function cargar(Request $request): RedirectResponse
    {
        if ($this->demostracion->cargada()) {
            return back()->with('info', 'Las tiendas de demostración ya están cargadas.');
        }

        CargarDemostracion::dispatch($request->user('plataforma')->id);

        return back()->with('exito', 'Cargando las tiendas de demostración. Tarda unos minutos; quedarán ocultas hasta que las muestre.');
    }

    public function visibilidad(VisibilidadDemostracionRequest $request): RedirectResponse
    {
        $visible = $request->boolean('visible');
        $this->demostracion->mostrar($visible);

        return back()->with('exito', $visible
            ? 'Las tiendas de demostración están a la vista, en el directorio y con su vitrina abierta.'
            : 'Las tiendas de demostración quedaron ocultas.');
    }
}
