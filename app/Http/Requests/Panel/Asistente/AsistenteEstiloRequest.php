<?php

namespace App\Http\Requests\Panel\Asistente;

use App\Enums\PlantillaVitrina;
use App\Http\Requests\Panel\ActualizarAparienciaRequest;
use App\Http\Requests\Solicitud;
use App\Rules\ImagenSegura;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Validation\Rule;

/** Paso «Su estilo»: plantilla, una de las paletas sugeridas y el logo (opcional). */
class AsistenteEstiloRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'plantilla' => ['required', Rule::enum(PlantillaVitrina::class)],
            'paleta' => ['required', 'integer', 'min:0', 'max:'.(count(TemaVitrina::PALETAS) - 1)],
            'logo' => ['nullable', 'file', 'max:'.ActualizarAparienciaRequest::KB_POR_IMAGEN, 'mimes:jpg,jpeg,png,webp', new ImagenSegura],
        ];
    }

    public function attributes(): array
    {
        return ['plantilla' => 'la plantilla', 'paleta' => 'los colores', 'logo' => 'el logo'];
    }
}
