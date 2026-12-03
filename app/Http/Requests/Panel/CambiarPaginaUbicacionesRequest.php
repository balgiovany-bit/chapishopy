<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;

/** Mostrar u ocultar la página «Nuestras ubicaciones», desde «Mi tienda». Solo quien edita la tienda. */
class CambiarPaginaUbicacionesRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return ['mostrar_ubicaciones' => ['required', 'boolean']];
    }

    public function attributes(): array
    {
        return ['mostrar_ubicaciones' => 'la página de ubicaciones'];
    }
}
