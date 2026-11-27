<?php

namespace App\Http\Requests;

/**
 * Mensaje en una solicitud de soporte (equipo, tienda o comprador). Texto
 * plano: se imprime escapado. "interno" solo lo usa el equipo de plataforma;
 * el servicio lo ignora para los demás.
 */
class MensajeSoporteRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['interno' => $this->boolean('interno')]);
    }

    public function rules(): array
    {
        return [
            'mensaje' => ['required', 'string', 'min:2', 'max:5000'],
            'interno' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['mensaje' => 'el mensaje'];
    }
}
