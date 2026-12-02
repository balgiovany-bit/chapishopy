<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/** Reglas comunes del slug (dirección pública) de una tienda. */
trait ValidaSlugTienda
{
    /** @param  int|null  $propia  la tienda que ya lo usa, cuando cambia el suyo */
    protected function reglasSlug(?int $propia = null): array
    {
        return [
            'required', 'string', 'min:3', 'max:60',
            'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            Rule::notIn(config('plataforma.slugs_reservados')),
            // Solo entre tiendas vivas: el borrado lógico libera el slug.
            Rule::unique('tiendas', 'slug')->whereNull('deleted_at')->ignore($propia),
        ];
    }

    protected function mensajesSlug(): array
    {
        return [
            'slug.regex' => 'Use solo minúsculas, números y guiones, sin espacios ni tildes.',
            'slug.not_in' => 'Esa dirección está reservada. Elija otra.',
            'slug.unique' => 'Esa dirección ya la usa otra tienda.',
        ];
    }
}
