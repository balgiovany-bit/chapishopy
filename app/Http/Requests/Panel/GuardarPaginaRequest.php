<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

/**
 * Página de contenido en Markdown. No hay HTML que validar: al mostrarse, el
 * renderizador escapa cualquier etiqueta. Aquí solo se acota su tamaño.
 */
class GuardarPaginaRequest extends Solicitud
{
    public const LARGO_MAXIMO_CONTENIDO = 60000;

    protected array $camposEnMinusculas = ['slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['publicada' => $this->boolean('publicada')]);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'contenido' => ['required', 'string', 'max:'.self::LARGO_MAXIMO_CONTENIDO],
            'publicada' => ['boolean'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'meta_titulo' => ['nullable', 'string', 'max:70'],
            'meta_descripcion' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'La dirección solo admite minúsculas, números y guiones.',
            'contenido.max' => 'El contenido es demasiado largo (máximo :max caracteres).',
        ];
    }

    public function attributes(): array
    {
        return [
            'titulo' => 'el título',
            'slug' => 'la dirección',
            'contenido' => 'el contenido',
            'orden' => 'el orden',
            'meta_titulo' => 'el título para buscadores',
            'meta_descripcion' => 'la descripción para buscadores',
        ];
    }
}
