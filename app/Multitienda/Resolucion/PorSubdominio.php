<?php

namespace App\Multitienda\Resolucion;

use App\Models\Tienda;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** {slug}.dominio_base: lista para cuando haya certificado comodín. */
class PorSubdominio implements EstrategiaResolucion
{
    public function resolver(Request $request): ?Tienda
    {
        $base = config('plataforma.dominio_base');
        $host = Str::lower($request->getHost());

        if (! $base || ! Str::endsWith($host, '.'.Str::lower($base))) {
            return null;
        }

        $slug = Str::beforeLast($host, '.'.Str::lower($base));

        // Un solo nivel: "a.b.dominio" no es una tienda.
        if ($slug === '' || str_contains($slug, '.')) {
            return null;
        }

        // Si la ruta declara el subdominio como parámetro, deja de ser parte de la firma de los controladores.
        $request->route()?->forgetParameter(PorSegmentoRuta::PARAMETRO);

        return Tienda::where('slug', $slug)->first();
    }
}
