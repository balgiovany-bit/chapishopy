<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Concerns\ValidaSlugTienda;
use App\Http\Requests\Solicitud;
use App\Rules\TelefonoGuatemala;
use Illuminate\Validation\Rule;

class CrearTiendaRequest extends Solicitud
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
            'plan_id' => ['required', 'integer', Rule::exists('planes', 'id')->where('activo', true)],
            'nombre_dueno' => ['required', 'string', 'min:2', 'max:120'],
            'email_dueno' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', new TelefonoGuatemala],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesSlug() + [
            'email_dueno.unique' => 'Ese correo ya tiene una cuenta en la plataforma.',
        ];
    }
}
