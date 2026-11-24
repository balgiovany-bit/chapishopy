<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoTienda;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Activar (publicar) o suspender una tienda. Volver a borrador no tiene sentido. */
class CambiarEstadoTiendaRequest extends Solicitud
{
    /** Bolsa de errores propia: la ficha de tienda tiene varios formularios. */
    protected $errorBag = 'estado';

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in([EstadoTienda::Activa->value, EstadoTienda::Suspendida->value])],
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
