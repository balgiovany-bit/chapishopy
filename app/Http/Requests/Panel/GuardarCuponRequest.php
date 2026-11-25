<?php

namespace App\Http\Requests\Panel;

use App\Enums\TipoCupon;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Rules\Monto;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Cupón: código único por tienda (en mayúsculas), con su tipo, valor y límites. */
class GuardarCuponRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $codigo = $this->input('codigo');
        $this->merge([
            'codigo' => is_string($codigo) ? mb_strtoupper(trim($codigo)) : $codigo,
            'activo' => $this->boolean('activo'),
            // El envío gratis no tiene valor propio.
            'valor' => $this->input('tipo') === TipoCupon::EnvioGratis->value ? '0' : $this->input('valor'),
        ]);
    }

    public function rules(): array
    {
        $valor = match ($this->input('tipo')) {
            TipoCupon::Porcentaje->value => ['required', 'numeric', 'min:1', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            TipoCupon::MontoFijo->value => ['required', 'string', new Monto],
            default => ['nullable'],
        };

        return [
            'codigo' => [
                'required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9\-_]+$/',
                Rule::unique('cupones', 'codigo')->where('tienda_id', app(ContextoTienda::class)->id())->ignore($this->route('cupon')?->id),
            ],
            'tipo' => ['required', Rule::enum(TipoCupon::class)],
            'valor' => $valor,
            'monto_minimo' => ['nullable', 'string', new Monto],
            'inicia_at' => ['nullable', 'date'],
            'termina_at' => ['nullable', 'date', 'after:inicia_at'],
            'limite_usos' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'limite_por_cliente' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.regex' => 'El código solo admite letras, números, guiones y guion bajo, sin espacios.',
            'codigo.unique' => 'Ya tiene un cupón con ese código.',
            'valor.max' => 'Un porcentaje no puede pasar de 100.',
            'termina_at.after' => 'El fin debe ser posterior al inicio.',
        ];
    }

    /**
     * Datos listos para guardar. Las fechas llegan en hora de Guatemala desde
     * el formulario y se guardan en UTC.
     *
     * @return array<string, mixed>
     */
    public function datosCupon(): array
    {
        $datos = $this->validated();

        foreach (['inicia_at', 'termina_at'] as $campo) {
            $datos[$campo] = filled($datos[$campo] ?? null)
                ? Carbon::parse($datos[$campo], config('app.zona_horaria_visual'))->utc()
                : null;
        }

        return $datos;
    }

    public function attributes(): array
    {
        return [
            'codigo' => 'el código',
            'tipo' => 'el tipo',
            'valor' => 'el valor',
            'monto_minimo' => 'la compra mínima',
            'inicia_at' => 'el inicio',
            'termina_at' => 'el fin',
            'limite_usos' => 'el límite de usos',
            'limite_por_cliente' => 'el límite por cliente',
        ];
    }
}
