<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;
use App\Rules\ImagenSegura;

/**
 * Fotos de producto: JPG, PNG o WebP validados por contenido, hasta 5 MB cada
 * una y 6 por petición. SVG no.
 */
class SubirImagenesRequest extends Solicitud
{
    public const MAXIMO_POR_PETICION = 6;

    public const KB_POR_ARCHIVO = 5120;

    public function rules(): array
    {
        return [
            'imagenes' => ['required', 'array', 'min:1', 'max:'.self::MAXIMO_POR_PETICION],
            'imagenes.*' => ['required', 'file', 'max:'.self::KB_POR_ARCHIVO, 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
            'texto_alternativo' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'imagenes.required' => 'Elija al menos una imagen.',
            'imagenes.max' => 'Suba como máximo :max imágenes a la vez.',
            'imagenes.*.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
            'imagenes.*.max' => 'Cada imagen debe pesar como máximo 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['imagenes.*' => 'la imagen', 'texto_alternativo' => 'el texto alternativo'];
    }
}
