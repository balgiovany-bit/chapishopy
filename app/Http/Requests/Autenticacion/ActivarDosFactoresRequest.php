<?php

namespace App\Http\Requests\Autenticacion;

use App\Http\Requests\Solicitud;

class ActivarDosFactoresRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        $codigo = $this->input('codigo');

        if (is_string($codigo)) {
            $this->merge(['codigo' => preg_replace('/\s+/', '', $codigo)]);
        }
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'digits:6'],
        ];
    }
}
