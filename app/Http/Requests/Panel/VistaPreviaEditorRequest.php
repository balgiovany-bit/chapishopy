<?php

namespace App\Http\Requests\Panel;

/**
 * Vista previa del editor de la tienda: las secciones y, si el editor las
 * trae, las pestañas de estilo y menú. Aquí solo se comprueba la forma; no se
 * rechaza un color a medio escribir. Lo que se pinta pasa por las mismas
 * listas blancas que la vitrina (ServicioApariencia::borrador y
 * ServicioMenuVitrina::desdeFormulario), y nada se guarda.
 */
class VistaPreviaEditorRequest extends GuardarPaginaInicioRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'apariencia' => ['sometimes', 'array'],
            'menu' => ['sometimes', 'array'],
        ];
    }

    /** @return array{apariencia?: array<string, mixed>, menu?: array<string, mixed>} */
    public function borrador(): array
    {
        return array_filter([
            'apariencia' => $this->validated('apariencia'),
            'menu' => $this->validated('menu'),
        ], 'is_array');
    }
}
