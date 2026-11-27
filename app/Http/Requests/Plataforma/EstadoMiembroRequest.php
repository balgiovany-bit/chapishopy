<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;

/** Activar o desactivar a un miembro del equipo. */
class EstadoMiembroRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['activo' => $this->boolean('activo')]);
    }

    public function rules(): array
    {
        return ['activo' => ['required', 'boolean']];
    }
}
