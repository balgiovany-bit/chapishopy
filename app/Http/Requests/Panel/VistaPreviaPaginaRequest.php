<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

/** Vista previa del Markdown de una página. No guarda nada. */
class VistaPreviaPaginaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'titulo' => ['nullable', 'string', 'max:120'],
            // Vacío vale: la vista previa al lado del editor se pinta desde la primera letra.
            'contenido' => ['nullable', 'string', 'max:'.GuardarPaginaRequest::LARGO_MAXIMO_CONTENIDO],
        ];
    }

    public function attributes(): array
    {
        return ['titulo' => 'el título', 'contenido' => 'el contenido'];
    }
}
