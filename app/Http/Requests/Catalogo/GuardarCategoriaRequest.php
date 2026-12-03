<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;
use App\Rules\ImagenSegura;

class GuardarCategoriaRequest extends Solicitud
{
    use ReglasCatalogo;

    protected array $camposEnMinusculas = ['slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['activa' => $this->boolean('activa'), 'solo_vitrina' => $this->boolean('solo_vitrina'), 'quitar_imagen' => $this->boolean('quitar_imagen')]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:80'],
            'slug' => $this->reglasSlug(),
            'parent_id' => ['nullable', 'integer', $this->categoriaDeLaTienda()],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'activa' => ['boolean'],
            'solo_vitrina' => ['boolean'],
            // Misma validación por contenido que las fotos de producto; SVG no.
            'imagen' => ['nullable', 'file', 'max:'.SubirImagenesRequest::KB_POR_ARCHIVO, 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
            'quitar_imagen' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'La dirección solo admite minúsculas, números y guiones.',
            'imagen.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
            'imagen.max' => 'La imagen debe pesar como máximo 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['parent_id' => 'la categoría superior', 'orden' => 'el orden', 'slug' => 'la dirección', 'imagen' => 'la imagen'];
    }
}
