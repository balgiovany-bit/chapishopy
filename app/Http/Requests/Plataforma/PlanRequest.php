<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\FuncionPlan;
use App\Http\Requests\Solicitud;
use App\Models\Plan;
use Illuminate\Validation\Rule;

/**
 * Plan de la plataforma. El precio es dinero: cadena con hasta dos decimales y
 * que quepa en DECIMAL(12,2), nunca float. Límite vacío = sin límite. El código
 * (slug) solo se elige al crear.
 */
class PlanRequest extends Solicitud
{
    private const DINERO = '/^\d{1,10}(\.\d{1,2})?\z/';

    protected array $camposEnMinusculas = ['slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'activo' => $this->boolean('activo'),
            // Sin ninguna casilla marcada el navegador no envía "funciones": es una lista vacía.
            'funciones' => $this->has('funciones') ? $this->input('funciones') : [],
        ]);
    }

    public function rules(): array
    {
        $limite = ['nullable', 'integer', 'min:0', 'max:1000000'];

        $reglas = [
            'nombre' => ['required', 'string', 'min:2', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio_mensual' => ['required', 'string', 'regex:'.self::DINERO],
            'comision_porcentaje' => ['required', 'string', 'regex:'.self::DINERO, 'numeric', 'between:0,100'],
            'limite_productos' => $limite,
            'limite_variantes_producto' => $limite,
            'limite_imagenes_producto' => $limite,
            'limite_empleados' => $limite,
            'limite_campos_propios' => $limite,
            'orden' => ['required', 'integer', 'min:0', 'max:255'],
            'activo' => ['boolean'],
            'funciones' => ['array'],
            'funciones.*' => ['string', 'distinct', Rule::in(FuncionPlan::valores())],
        ];

        if ($this->isMethod('post')) {
            $reglas['slug'] = ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique(Plan::class, 'slug')];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'precio_mensual.regex' => 'Escriba el precio en quetzales con hasta dos decimales, por ejemplo 149.00.',
            'comision_porcentaje.regex' => 'Escriba el porcentaje con hasta dos decimales, por ejemplo 3.00.',
            'slug.regex' => 'Use minúsculas, números y guiones.',
            'funciones.*.in' => 'Esa función no existe.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'el nombre', 'slug' => 'el código', 'precio_mensual' => 'el precio',
            'comision_porcentaje' => 'la comisión', 'orden' => 'el orden',
        ];
    }
}
