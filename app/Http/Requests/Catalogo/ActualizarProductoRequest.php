<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;

class ActualizarProductoRequest extends Solicitud
{
    use ReglasCatalogo;

    protected array $camposEnMinusculas = ['slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['destacado' => $this->boolean('destacado'), 'solo_apartado' => $this->boolean('solo_apartado')]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:150'],
            'slug' => $this->reglasSlug(),
            'categoria_id' => ['nullable', 'integer', $this->categoriaDeLaTienda()],
            'marca_id' => ['nullable', 'integer', $this->marcaDeLaTienda()],
            'descripcion_corta' => ['nullable', 'string', 'max:300'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'destacado' => ['boolean'],
            'solo_apartado' => ['boolean'],
            'meta_titulo' => ['nullable', 'string', 'max:70'],
            'meta_descripcion' => ['nullable', 'string', 'max:160'],
            // El tipo de cada valor lo revisa ServicioCamposProducto contra los campos de la tienda.
            'especificaciones' => ['nullable', 'array', 'max:100'],
            'especificaciones.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'categoria_id' => 'la categoría',
            'marca_id' => 'la marca',
            'descripcion_corta' => 'la descripción corta',
            'meta_titulo' => 'el título para buscadores',
            'meta_descripcion' => 'la descripción para buscadores',
        ];
    }
}
