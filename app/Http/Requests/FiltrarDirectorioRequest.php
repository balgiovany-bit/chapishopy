<?php

namespace App\Http\Requests;

use App\Enums\RubroTienda;
use Illuminate\Validation\Rule;

/** Filtro del directorio público: solo un rubro de la lista. */
class FiltrarDirectorioRequest extends Solicitud
{
    public function rules(): array
    {
        return ['rubro' => ['nullable', 'string', Rule::enum(RubroTienda::class)]];
    }
}
