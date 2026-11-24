<?php

namespace App\Http\Requests\Panel;

use App\Enums\RegimenFiscal;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use Illuminate\Validation\Rule;

/**
 * Datos generales y fiscales de la tienda. No acepta tienda_id ni slug: la
 * tienda es la del contexto y su dirección pública solo la cambia la plataforma.
 */
class ActualizarTiendaRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    /** Se autoriza antes de validar: un empleado recibe 403, no errores de formulario. */
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // El NIT se escribe con o sin guion; se guarda sin separadores y con la K en mayúscula.
        $nit = $this->input('nit');
        if (is_string($nit)) {
            $this->merge(['nit' => strtoupper(str_replace(['-', ' '], '', $nit)) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            // NIT de longitud variable (el CUI de 13 dígitos también sirve como NIT).
            'nit' => ['nullable', 'string', 'regex:/^[0-9]{5,12}[0-9K]$/'],
            'regimen_fiscal' => ['required', Rule::enum(RegimenFiscal::class)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'departamento_id' => ['nullable', 'required_with:municipio_id', 'integer', Rule::exists('departamentos', 'id')],
            'municipio_id' => [
                'nullable', 'integer',
                Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'telefono.regex' => 'Escriba un teléfono de 8 dígitos o con código de país.',
            'nit.regex' => 'Escriba un NIT válido (solo números, puede terminar en K) o un CUI de 13 dígitos.',
            'municipio_id.exists' => 'El municipio no pertenece al departamento elegido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => 'el correo de contacto',
            'nit' => 'el NIT',
            'regimen_fiscal' => 'el régimen fiscal',
            'direccion' => 'la dirección',
            'departamento_id' => 'el departamento',
            'municipio_id' => 'el municipio',
        ];
    }
}
