<?php

namespace App\Http\Requests\Vitrina;

use App\Enums\CategoriaSolicitud;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/**
 * Queja o sugerencia de un comprador. Solo las categorías de comprador. El
 * número de pedido, si viene, lo comprueba el servicio contra esta tienda.
 */
class QuejaRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'categoria' => ['required', 'string', Rule::in(array_map(fn ($c) => $c->value, CategoriaSolicitud::deComprador()))],
            'pedido_numero' => ['nullable', 'string', 'regex:/^\d{1,12}\z/'],
            'asunto' => ['required', 'string', 'min:4', 'max:150'],
            'mensaje' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'su nombre', 'email' => 'su correo', 'categoria' => 'el tipo',
            'pedido_numero' => 'el número de pedido', 'asunto' => 'el asunto', 'mensaje' => 'el mensaje',
        ];
    }
}
