<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use App\Rules\NitGuatemala;
use App\Rules\TelefonoGuatemala;

/**
 * Datos personales del comprador. El correo no está aquí a propósito: es su
 * identidad en la tienda y cambiarlo exigiría volver a verificarlo.
 */
class DatosClienteRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'telefono' => TelefonoGuatemala::normalizar($this->input('telefono')),
            'nit' => NitGuatemala::normalizar($this->input('nit')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'telefono' => ['nullable', 'string', new TelefonoGuatemala],
            'nit' => ['nullable', 'string', 'max:13', new NitGuatemala(permitirConsumidorFinal: true)],
        ];
    }

    /** @return array{nombre: string, telefono: ?string, nit: ?string} Consumidor final se guarda como NIT vacío. */
    public function datos(): array
    {
        $nit = $this->validated('nit');

        return [
            'nombre' => $this->validated('nombre'),
            'telefono' => $this->validated('telefono'),
            'nit' => $nit === 'CF' ? null : $nit,
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'el nombre', 'telefono' => 'el teléfono', 'nit' => 'el NIT'];
    }
}
