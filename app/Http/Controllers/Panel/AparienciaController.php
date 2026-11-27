<?php

namespace App\Http\Controllers\Panel;

use App\Enums\PlantillaVitrina;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarAparienciaRequest;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Vitrina\EnlaceWhatsApp;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Apariencia de la vitrina de la tienda activa. Nunca recibe un id de tienda. */
class AparienciaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioApariencia $apariencia,
    ) {}

    public function edit(): View
    {
        $this->authorize('update', $this->contexto->tienda());
        $apariencia = $this->apariencia->actual();
        $personalizacion = $this->apariencia->personalizacion();

        return view('panel.apariencia.edit', [
            'apariencia' => $apariencia,
            'personalizacion' => $personalizacion,
            'tema' => TemaVitrina::desde($apariencia, $personalizacion),
            'plantillas' => PlantillaVitrina::cases(),
            'tieneWhatsApp' => EnlaceWhatsApp::para($this->contexto->tienda(), '') !== null,
        ]);
    }

    public function update(ActualizarAparienciaRequest $request): RedirectResponse
    {
        $this->apariencia->actualizar(
            $request->safe()->only(['color_primario', 'color_secundario', 'plantilla', 'mostrar_marca_plataforma']),
            $request->file('logo'),
            $request->file('banner'),
            $request->boolean('quitar_logo'),
            $request->boolean('quitar_banner'),
            $request->personalizacion(),
        );

        return redirect()->route('panel.apariencia.edit')->with('exito', 'Apariencia guardada. Así la verán sus compradores.');
    }
}
