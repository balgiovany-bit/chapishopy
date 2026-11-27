<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoSolicitud;
use App\Enums\PrioridadSolicitud;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Estado, prioridad y asignación de una solicitud. Quién puede recibirla lo decide el servicio. */
class ActualizarSolicitudRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::enum(EstadoSolicitud::class)],
            'prioridad' => ['required', 'string', Rule::enum(PrioridadSolicitud::class)],
            'asignada_a' => ['nullable', 'integer'],
        ];
    }
}
