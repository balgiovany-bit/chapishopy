<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Rules\ImagenSegura;

/** Imagen de una sección del editor: JPG, PNG o WebP validados por contenido, hasta 5 MB. */
class SubirImagenSeccionRequest extends Solicitud
{
    public const KB_MAXIMO = 5120;

    public function rules(): array
    {
        return [
            'imagen' => ['required', 'file', 'max:'.self::KB_MAXIMO, 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.required' => 'Elija una imagen.',
            'imagen.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
            'imagen.max' => 'La imagen debe pesar como máximo 5 MB.',
        ];
    }
}
