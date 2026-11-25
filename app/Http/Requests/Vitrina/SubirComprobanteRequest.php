<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use App\Rules\ImagenSegura;

/** Foto del comprobante de transferencia: JPG, PNG o WebP validados por contenido. SVG no. */
class SubirComprobanteRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'comprobante' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
        ];
    }

    public function messages(): array
    {
        return [
            'comprobante.required' => 'Elija la foto de su comprobante.',
            'comprobante.mimes' => 'El comprobante debe ser una foto JPG, PNG o WebP.',
            'comprobante.max' => 'La foto debe pesar como máximo 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['comprobante' => 'el comprobante'];
    }
}
