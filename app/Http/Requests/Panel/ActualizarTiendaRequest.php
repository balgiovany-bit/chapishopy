<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

/**
 * Datos generales de la tienda. No acepta tienda_id ni slug: la tienda es la
 * del contexto y su dirección pública solo la cambia la plataforma.
 */
class ActualizarTiendaRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['correo_contacto'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'correo_contacto' => ['nullable', 'string', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
        ];
    }

    public function messages(): array
    {
        return ['telefono.regex' => 'Escriba un teléfono de 8 dígitos o con código de país.'];
    }
}
