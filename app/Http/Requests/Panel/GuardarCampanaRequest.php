<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Servicios\Correos\ServicioCampanas;
use Illuminate\Validation\Rule;

/** Texto de una campaña por correo. Que la categoría sea de la tienda lo comprueba el servicio, con el ámbito. */
class GuardarCampanaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'asunto' => ['required', 'string', 'max:150'],
            'titulo' => ['required', 'string', 'max:120'],
            'mensaje' => ['required', 'string', 'max:5000'],
            'boton_texto' => ['nullable', 'string', 'max:40'],
            'boton_destino' => ['required', Rule::in(ServicioCampanas::DESTINOS)],
            'categoria_id' => ['nullable', 'required_if:boton_destino,categoria', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'asunto' => 'el asunto',
            'titulo' => 'el título',
            'mensaje' => 'el mensaje',
            'boton_texto' => 'el texto del botón',
            'boton_destino' => 'a dónde lleva el botón',
            'categoria_id' => 'la categoría',
        ];
    }

    /** @return array{asunto: string, titulo: string, mensaje: string, boton_texto: ?string, boton_destino: string, categoria_id: ?int} */
    public function datosCampana(): array
    {
        $datos = $this->safe()->only(['asunto', 'titulo', 'mensaje', 'boton_texto', 'boton_destino', 'categoria_id']);

        return [
            'asunto' => $datos['asunto'],
            'titulo' => $datos['titulo'],
            'mensaje' => $datos['mensaje'],
            'boton_texto' => $datos['boton_texto'] ?? null,
            'boton_destino' => $datos['boton_destino'],
            'categoria_id' => isset($datos['categoria_id']) ? (int) $datos['categoria_id'] : null,
        ];
    }
}
