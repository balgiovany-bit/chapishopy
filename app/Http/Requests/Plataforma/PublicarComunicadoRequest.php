<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\TonoComunicado;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Comunicado a los comercios. Texto plano; el fin, si lo hay, debe ser futuro. */
class PublicarComunicadoRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'min:4', 'max:120'],
            'cuerpo' => ['required', 'string', 'min:10', 'max:2000'],
            'tono' => ['required', 'string', Rule::enum(TonoComunicado::class)],
            'visible_desde' => ['nullable', 'date'],
            'visible_hasta' => ['nullable', 'date', 'after:now', 'after:visible_desde'],
        ];
    }

    public function messages(): array
    {
        return ['visible_hasta.after' => 'El fin debe ser posterior al inicio y a este momento.'];
    }

    public function attributes(): array
    {
        return ['titulo' => 'el título', 'cuerpo' => 'el texto', 'tono' => 'el tipo', 'visible_desde' => 'el inicio', 'visible_hasta' => 'el fin'];
    }
}
