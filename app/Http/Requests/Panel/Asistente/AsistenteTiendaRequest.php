<?php

namespace App\Http\Requests\Panel\Asistente;

use App\Enums\RegimenFiscal;
use App\Enums\RubroTienda;
use App\Http\Requests\Panel\ActualizarTiendaRequest;
use App\Rules\NitGuatemala;
use App\Rules\TelefonoGuatemala;
use Illuminate\Validation\Rule;

/**
 * Paso «Su tienda» del asistente: lo esencial para abrir, todo obligatorio.
 * Normaliza y autoriza como los datos de la tienda del panel.
 */
class AsistenteTiendaRequest extends ActualizarTiendaRequest
{
    public function rules(): array
    {
        return [
            'rubro' => ['required', 'string', Rule::enum(RubroTienda::class)],
            'telefono' => ['required', 'string', new TelefonoGuatemala],
            'nit' => ['required', 'string', new NitGuatemala],
            'regimen_fiscal' => ['required', Rule::enum(RegimenFiscal::class)],
            'departamento_id' => ['required', 'integer', Rule::exists('departamentos', 'id')],
            'municipio_id' => ['required', 'integer', Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id'))],
            'direccion' => ['nullable', 'string', 'max:255'],
        ] + $this->reglasUbicacion();
    }

    public function messages(): array
    {
        return parent::messages() + ['rubro.required' => 'Elija qué vende su tienda.'];
    }
}
