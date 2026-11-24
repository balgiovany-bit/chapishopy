<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;

class GuardarCategoriaRequest extends Solicitud
{
    use ReglasCatalogo;

    protected array $camposEnMinusculas = ['slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['activa' => $this->boolean('activa')]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:80'],
            'slug' => $this->reglasSlug(),
            'parent_id' => ['nullable', 'integer', $this->categoriaDeLaTienda()],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'activa' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['parent_id' => 'la categoría superior', 'orden' => 'el orden', 'slug' => 'la dirección'];
    }
}
