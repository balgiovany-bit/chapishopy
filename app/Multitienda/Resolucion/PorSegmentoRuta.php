<?php

namespace App\Multitienda\Resolucion;

use App\Models\Tienda;
use Illuminate\Http\Request;

/** /tienda/{tienda}: el slug viaja como parámetro de ruta. */
class PorSegmentoRuta implements EstrategiaResolucion
{
    public const PARAMETRO = 'tienda';

    public function resolver(Request $request): ?Tienda
    {
        $slug = $request->route(self::PARAMETRO);

        if (! is_string($slug) || $slug === '') {
            return null;
        }

        // El parámetro deja de ser parte de la firma de los controladores.
        $request->route()?->forgetParameter(self::PARAMETRO);

        return Tienda::where('slug', $slug)->first();
    }
}
