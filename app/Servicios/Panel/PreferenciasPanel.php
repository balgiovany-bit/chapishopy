<?php

namespace App\Servicios\Panel;

use Illuminate\Http\Request;

/**
 * Panel oscuro y letra grande: preferencia de cada persona en su navegador.
 * Las escribe el JS del panel en dos cookies sin cifrar (no llevan nada
 * sensible) y aquí se leen para que la página nazca ya con el tema, sin
 * parpadeo. Solo se aceptan los valores de la lista; cualquier otro es «nada».
 */
final class PreferenciasPanel
{
    public const COOKIE_TEMA = 'panel_tema';

    public const COOKIE_LETRA = 'panel_letra';

    /** @return array{tema: 'oscuro'|null, letra: 'grande'|null} */
    public static function desde(Request $request): array
    {
        return [
            'tema' => $request->cookie(self::COOKIE_TEMA) === 'oscuro' ? 'oscuro' : null,
            'letra' => $request->cookie(self::COOKIE_LETRA) === 'grande' ? 'grande' : null,
        ];
    }
}
