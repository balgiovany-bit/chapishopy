<?php

namespace App\Http\Requests\Panel;

use App\Enums\CategoriaSolicitud;
use App\Http\Requests\Solicitud;
use App\Models\SolicitudSoporte;
use Illuminate\Validation\Rule;

/** Solicitud de ayuda desde el panel. La tienda sale del usuario, nunca de aquí. */
class SolicitudSoporteRequest extends Solicitud
{
    /** Se autoriza antes de validar: un empleado recibe 403, no errores de formulario. */
    public function authorize(): bool
    {
        return $this->user()->can('create', SolicitudSoporte::class);
    }

    public function rules(): array
    {
        return [
            'categoria' => ['required', 'string', Rule::in(array_map(fn ($c) => $c->value, CategoriaSolicitud::deComercio()))],
            'asunto' => ['required', 'string', 'min:4', 'max:150'],
            'mensaje' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['categoria' => 'el tema', 'asunto' => 'el asunto', 'mensaje' => 'el detalle'];
    }
}
