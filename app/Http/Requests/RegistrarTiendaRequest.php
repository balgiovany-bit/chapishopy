<?php

namespace App\Http\Requests;

use App\Enums\RubroTienda;
use App\Http\Requests\Concerns\ValidaSlugTienda;
use App\Rules\TelefonoGuatemala;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Registro público de un comercio nuevo. */
class RegistrarTiendaRequest extends Solicitud
{
    use ValidaSlugTienda;

    protected array $camposEnMinusculas = ['email_dueno', 'slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['telefono' => TelefonoGuatemala::normalizar($this->input('telefono'))]);
    }

    public function rules(): array
    {
        return [
            'nombre_tienda' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => $this->reglasSlug(),
            'nombre_dueno' => ['required', 'string', 'min:2', 'max:120'],
            'email_dueno' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', new TelefonoGuatemala],
            'rubro' => ['required', 'string', Rule::enum(RubroTienda::class)],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terminos' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesSlug() + [
            'email_dueno.unique' => 'Ya existe una cuenta con ese correo. Ingrese al panel o use otro.',
            'terminos.accepted' => 'Debe aceptar las condiciones del servicio.',
            'rubro.required' => 'Elija qué vende su tienda.',
        ];
    }

    public function attributes(): array
    {
        return ['email_dueno' => 'su correo', 'nombre_dueno' => 'su nombre', 'terminos' => 'las condiciones'];
    }
}
