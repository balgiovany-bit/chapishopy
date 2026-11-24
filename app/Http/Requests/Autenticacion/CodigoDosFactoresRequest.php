<?php

namespace App\Http\Requests\Autenticacion;

use App\Http\Requests\Solicitud;

/** Código de la aplicación autenticadora (6 dígitos) o de recuperación (XXXXX-XXXXX). */
class CodigoDosFactoresRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        $codigo = $this->input('codigo');

        if (is_string($codigo)) {
            $this->merge(['codigo' => strtoupper(str_replace(' ', '', $codigo))]);
        }
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'regex:/^(\d{6}|[A-Z2-7]{5}-?[A-Z2-7]{5})$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.regex' => 'Escriba los 6 dígitos de su aplicación o un código de recuperación.',
        ];
    }
}
