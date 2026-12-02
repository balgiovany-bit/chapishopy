<?php

namespace App\Http\Requests;

use App\Enums\RubroTienda;
use App\Rules\TelefonoGuatemala;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Registro público de un comercio nuevo. El enlace no se pide: sale del nombre. */
class RegistrarTiendaRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email_dueno'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['telefono' => TelefonoGuatemala::normalizar($this->input('telefono'))]);
    }

    public function rules(): array
    {
        return [
            'nombre_tienda' => ['required', 'string', 'min:2', 'max:120'],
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
        return [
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
