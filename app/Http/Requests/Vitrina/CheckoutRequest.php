<?php

namespace App\Http\Requests\Vitrina;

use App\Enums\MetodoEntrega;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/**
 * Datos del comprador para crear el pedido. Ningún monto está en las reglas:
 * subtotal, descuento, envío y total los calcula el servidor, y lo que mande
 * el navegador no llega al servicio. Que el punto de retiro y la tarifa sean
 * de esta tienda lo decide el servicio, con el ámbito de tienda.
 */
class CheckoutRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // El NIT se escribe con o sin guion; "cf" vale como consumidor final.
        $nit = $this->input('nit');
        $nit = is_string($nit) ? strtoupper(str_replace(['-', ' '], '', $nit)) : $nit;

        $this->merge([
            'nit' => $nit === '' || $nit === null ? 'CF' : $nit,
            'nombre_facturacion' => $this->input('nombre_facturacion') ?: ($nit === 'CF' || $nit === '' || $nit === null ? 'Consumidor final' : $this->input('nombre')),
        ]);
    }

    public function rules(): array
    {
        $envio = 'required_if:metodo_entrega,'.MetodoEntrega::Envio->value;

        return [
            'llave_idempotencia' => ['required', 'uuid'],
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'telefono' => ['required', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'metodo_entrega' => ['required', Rule::enum(MetodoEntrega::class)],
            'departamento_id' => ['nullable', $envio, 'integer', Rule::exists('departamentos', 'id')],
            'municipio_id' => [
                'nullable', $envio, 'integer',
                Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id')),
            ],
            'direccion' => ['nullable', $envio, 'string', 'max:255'],
            'referencia' => ['nullable', 'string', 'max:255'],
            'punto_retiro_id' => ['nullable', 'required_if:metodo_entrega,'.MetodoEntrega::Retiro->value, 'integer'],
            'nit' => ['required', 'string', 'regex:/^(CF|[0-9]{5,12}[0-9K])$/'],
            'nombre_facturacion' => ['required', 'string', 'max:120'],
            'cupon' => ['nullable', 'string', 'max:40'],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'telefono.regex' => 'Escriba un teléfono de 8 dígitos o con código de país.',
            'nit.regex' => 'Escriba un NIT válido (solo números, puede terminar en K) o deje CF.',
            'municipio_id.exists' => 'El municipio no pertenece al departamento elegido.',
            'departamento_id.required_if' => 'Elija el departamento de entrega.',
            'municipio_id.required_if' => 'Elija el municipio de entrega.',
            'direccion.required_if' => 'Escriba la dirección de entrega.',
            'punto_retiro_id.required_if' => 'Elija dónde recogerá su pedido.',
            'llave_idempotencia.*' => 'El formulario venció. Recargue la página.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'el nombre',
            'email' => 'el correo',
            'telefono' => 'el teléfono',
            'direccion' => 'la dirección',
            'referencia' => 'la referencia',
            'nit' => 'el NIT',
            'nombre_facturacion' => 'el nombre para la factura',
            'cupon' => 'el cupón',
            'notas' => 'las notas',
        ];
    }

    /** Solo los campos que el servicio usa; nunca montos. */
    public function datosPedido(): array
    {
        return $this->safe()->only([
            'llave_idempotencia', 'nombre', 'email', 'telefono', 'metodo_entrega', 'departamento_id', 'municipio_id',
            'direccion', 'referencia', 'punto_retiro_id', 'nit', 'nombre_facturacion', 'cupon', 'notas',
        ]) + ['departamento_id' => null, 'municipio_id' => null, 'punto_retiro_id' => null];
    }
}
