<?php

namespace App\Http\Requests\Panel\Asistente;

use App\Http\Requests\Panel\SubirImagenSeccionRequest;
use App\Http\Requests\Solicitud;
use App\Rules\ImagenSegura;
use App\Servicios\Vitrina\Bloques\Disenos;
use Illuminate\Validation\Rule;

/** Paso «Su portada»: un diseño listo, el título, la descripción y la imagen (opcional). */
class AsistentePortadaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'diseno' => ['required', 'string', Rule::in(array_keys(Disenos::todos()))],
            'titulo' => ['required', 'string', 'min:2', 'max:90'],
            'subtitulo' => ['nullable', 'string', 'max:240'],
            'imagen' => ['nullable', 'file', 'max:'.SubirImagenSeccionRequest::KB_MAXIMO, 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
        ];
    }

    public function attributes(): array
    {
        return ['diseno' => 'el diseño', 'titulo' => 'el título', 'subtitulo' => 'la descripción', 'imagen' => 'la imagen'];
    }
}
