<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Cambio manual de plan o estado: el cobro de la suscripción está simulado. */
class CambiarSuscripcionRequest extends Solicitud
{
    /** Bolsa de errores propia: la ficha de tienda tiene varios formularios. */
    protected $errorBag = 'suscripcion';

    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('planes', 'id')->where('activo', true)],
            'estado' => ['required', Rule::enum(EstadoSuscripcion::class)],
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
