<?php

namespace App\Http\Requests\Panel\Asistente;

use App\Http\Requests\Catalogo\CrearProductoRequest;
use App\Http\Requests\Catalogo\SubirImagenesRequest;
use App\Rules\ImagenSegura;

/**
 * Paso «Productos»: un producto sencillo (un precio, sus existencias) con una
 * foto. Las mismas reglas que el alta del panel, categoría de la tienda incluida.
 */
class AsistenteProductoRequest extends CrearProductoRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['tiene_opciones' => '0']);
        parent::prepareForValidation();
    }

    public function rules(): array
    {
        return parent::rules() + [
            'foto' => ['nullable', 'file', 'max:'.SubirImagenesRequest::KB_POR_ARCHIVO, 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
        ];
    }
}
