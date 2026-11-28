<?php

namespace App\Http\Requests\Catalogo;

use App\Multitienda\ContextoTienda;
use App\Rules\Monto;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/** Reglas compartidas por los formularios del catálogo. */
trait ReglasCatalogo
{
    /** El <select> no limita las opciones: la categoría debe existir y ser de la tienda activa. */
    protected function categoriaDeLaTienda(): Exists
    {
        return Rule::exists('categorias', 'id')
            ->where('tienda_id', app(ContextoTienda::class)->id())
            ->whereNull('deleted_at');
    }

    /** Igual que la categoría: la marca debe existir, estar vigente y ser de la tienda activa. */
    protected function marcaDeLaTienda(): Exists
    {
        return Rule::exists('marcas', 'id')
            ->where('tienda_id', app(ContextoTienda::class)->id())
            ->whereNull('deleted_at');
    }

    protected function reglasSlug(): array
    {
        return ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];
    }

    protected function reglasMonto(bool $requerido = true): array
    {
        return [$requerido ? 'required' : 'nullable', 'string', new Monto];
    }

    protected function reglasStock(): array
    {
        return ['required', 'integer', 'min:0', 'max:1000000'];
    }

    /** Montos y enteros llegan como texto; se recortan y la coma decimal no se acepta en silencio. */
    protected function normalizarTexto(array $campos): void
    {
        $normalizados = [];

        foreach ($campos as $campo) {
            $valor = data_get($this->all(), $campo);
            if (is_string($valor)) {
                data_set($normalizados, $campo, trim($valor));
            }
        }

        if ($normalizados !== []) {
            $this->merge($normalizados);
        }
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'La dirección solo admite minúsculas, números y guiones.',
        ];
    }
}
