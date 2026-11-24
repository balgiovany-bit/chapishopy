<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Concerns\ValidaSlugTienda;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class CrearTiendaRequest extends Solicitud
{
    use ValidaSlugTienda;

    protected array $camposEnMinusculas = ['email_dueno', 'slug'];

    public function rules(): array
    {
        return [
            'nombre_tienda' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => $this->reglasSlug(),
            'plan_id' => ['required', 'integer', Rule::exists('planes', 'id')->where('activo', true)],
            'nombre_dueno' => ['required', 'string', 'min:2', 'max:120'],
            'email_dueno' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesSlug() + [
            'email_dueno.unique' => 'Ese correo ya tiene una cuenta en la plataforma.',
            'telefono.regex' => 'Escriba un teléfono de 8 dígitos o con código de país.',
        ];
    }
}
