<?php

namespace App\Http\Requests\Panel;

use App\Enums\RegimenFiscal;
use App\Enums\RubroTienda;
use App\Http\Requests\Concerns\ValidaUbicacion;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Rules\NitGuatemala;
use App\Rules\TelefonoGuatemala;
use App\Servicios\Fiscal\FrasesFel;
use Illuminate\Validation\Rule;

/**
 * Datos generales y fiscales de la tienda. No acepta tienda_id ni slug: la
 * tienda es la del contexto y su dirección pública solo la cambia la plataforma.
 */
class ActualizarTiendaRequest extends Solicitud
{
    use ValidaUbicacion;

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
        // El teléfono, sin código de país ni separadores.
        $this->merge([
            'nit' => NitGuatemala::normalizar($this->input('nit')),
            'telefono' => TelefonoGuatemala::normalizar($this->input('telefono')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            // De qué se trata la tienda: texto plano para el directorio y la vitrina.
            'descripcion' => ['nullable', 'string', 'max:300'],
            'rubro' => ['nullable', 'string', Rule::enum(RubroTienda::class)],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', new TelefonoGuatemala],
            // El NIT del comercio emite sus facturas: dígito verificador o CUI válido. Nunca CF.
            'nit' => ['nullable', 'string', new NitGuatemala],
            'regimen_fiscal' => ['required', Rule::enum(RegimenFiscal::class)],
            // Datos del emisor en el DTE: establecimiento registrado en la SAT y régimen de ISR (frase 1).
            'codigo_establecimiento' => ['nullable', 'integer', 'between:1,9999'],
            'escenario_isr' => ['nullable', 'integer', Rule::in(array_keys(FrasesFel::ESCENARIOS_ISR))],
            'direccion' => ['nullable', 'string', 'max:255'],
            'departamento_id' => ['nullable', 'required_with:municipio_id', 'integer', Rule::exists('departamentos', 'id')],
            'municipio_id' => [
                'nullable', 'integer',
                Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id')),
            ],
        ] + $this->reglasUbicacion();
    }

    public function messages(): array
    {
        return [
            'municipio_id.exists' => 'El municipio no pertenece al departamento elegido.',
        ] + $this->mensajesUbicacion();
    }

    public function attributes(): array
    {
        return [
            'email' => 'el correo de contacto',
            'nit' => 'el NIT',
            'regimen_fiscal' => 'el régimen fiscal',
            'codigo_establecimiento' => 'el código de establecimiento',
            'escenario_isr' => 'el régimen de ISR',
            'direccion' => 'la dirección',
            'departamento_id' => 'el departamento',
            'municipio_id' => 'el municipio',
        ];
    }
}
