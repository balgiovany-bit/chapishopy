<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;

class GenerarVariantesRequest extends Solicitud
{
    use ReglasCatalogo;

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->normalizarTexto(['precio', 'stock']);
    }

    public function rules(): array
    {
        return [
            'combinaciones' => ['required', 'array', 'min:1', 'max:500'],
            'combinaciones.*' => ['required', 'string', 'max:100', 'regex:/^\d+(-\d+)*$/'],
            'precio' => $this->reglasMonto(),
            'stock' => $this->reglasStock(),
        ];
    }

    public function messages(): array
    {
        return ['combinaciones.required' => 'Marque al menos una combinación.'];
    }

    public function attributes(): array
    {
        return ['precio' => 'el precio', 'stock' => 'el stock inicial'];
    }
}
