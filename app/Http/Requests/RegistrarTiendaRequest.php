<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaSlugTienda;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Registro público de un comercio nuevo. */
class RegistrarTiendaRequest extends Solicitud
{
    use ValidaSlugTienda;

    protected array $camposEnMinusculas = ['email_dueno', 'slug'];

    public function rules(): array
    {
        return [
            'nombre_tienda' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => $this->reglasSlug(),
            'nombre_dueno' => ['required', 'string', 'min:2', 'max:120'],
            'email_dueno' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terminos' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesSlug() + [
            'email_dueno.unique' => 'Ya existe una cuenta con ese correo. Ingrese al panel o use otro.',
            'telefono.regex' => 'Escriba un teléfono de 8 dígitos o con código de país.',
            'terminos.accepted' => 'Debe aceptar las condiciones del servicio.',
        ];
    }

    public function attributes(): array
    {
        return ['email_dueno' => 'su correo', 'nombre_dueno' => 'su nombre', 'terminos' => 'las condiciones'];
    }
}
