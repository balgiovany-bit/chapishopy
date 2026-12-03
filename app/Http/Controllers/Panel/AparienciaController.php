<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarAparienciaRequest;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioApariencia;
use Illuminate\Http\RedirectResponse;

/**
 * Apariencia de la vitrina de la tienda activa. Nunca recibe un id de tienda.
 *
 * Desde el 03/12/2026 se edita en el editor de la tienda (pestañas Estilo,
 * Logo y Pie): esta dirección lleva allá para no romper enlaces guardados, y
 * el guardado por formulario se conserva con sus validaciones.
 */
class AparienciaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioApariencia $apariencia,
    ) {}

    public function edit(): RedirectResponse
    {
        $this->authorize('update', $this->contexto->tienda());

        return redirect()->route('panel.editor.edit', ['pestana' => 'estilo']);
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

        return redirect()->route('panel.editor.edit', ['pestana' => 'estilo'])->with('exito', 'Apariencia guardada. Así la verán sus compradores.');
    }
}
