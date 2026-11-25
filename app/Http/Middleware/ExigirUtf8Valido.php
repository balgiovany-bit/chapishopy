<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rechaza con 400 una petición cuyo texto no sea UTF-8 válido, en la URL o en
 * el cuerpo, a cualquier profundidad. Sin esto, unos bytes en Latin-1 llegaban
 * hasta MySQL (utf8mb4) y producían un error 500: cualquiera podía provocar
 * errores internos a voluntad. Los archivos subidos no se revisan aquí; su
 * contenido lo valida ImagenSegura.
 */
class ExigirUtf8Valido
{
    public function handle(Request $request, Closure $next): Response
    {
        $textos = array_merge($request->query->all(), $request->request->all(), [$request->getPathInfo()]);

        abort_unless($this->esValido($textos), Response::HTTP_BAD_REQUEST, 'La petición contiene texto con una codificación no válida.');

        return $next($request);
    }

    private function esValido(mixed $valor): bool
    {
        if (is_array($valor)) {
            foreach ($valor as $llave => $elemento) {
                if (! $this->esValido((string) $llave) || ! $this->esValido($elemento)) {
                    return false;
                }
            }

            return true;
        }

        return ! is_string($valor) || mb_check_encoding($valor, 'UTF-8');
    }
}
