<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioApariencia;

/**
 * Quitar el fondo de un logo: el guardado o uno subido en esta sesión del
 * editor, siempre de la carpeta de la tienda activa.
 */
class QuitarFondoLogoRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return [
            'logo' => ['required', 'string', 'max:120', 'regex:'.app(ServicioApariencia::class)->patronLogo()],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.required' => 'Primero suba un logo.',
            'logo.regex' => 'Ese logo no es de su tienda.',
        ];
    }
}
