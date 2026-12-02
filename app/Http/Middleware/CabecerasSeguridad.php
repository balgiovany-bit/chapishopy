<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad en todas las respuestas web.
 *
 * La CSP solo admite scripts y estilos propios con nonce, imágenes propias y
 * del CDN configurado (no de cualquier origen), y ningún marco externo.
 */
class CabecerasSeguridad
{
    /** Atributo de la petición que pone el controlador de la vista previa del editor. */
    public const PERMITIR_MARCO_PROPIO = 'permitir_marco_propio';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $respuesta = $next($request);

        // Solo la vista previa del editor de la tienda se deja enmarcar, y solo por el propio sitio.
        $marcoPropio = $request->attributes->get(self::PERMITIR_MARCO_PROPIO) === true;

        $respuesta->headers->set('Content-Security-Policy', $this->politica($nonce, $marcoPropio));
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('X-Frame-Options', $marcoPropio ? 'SAMEORIGIN' : 'DENY');
        $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $respuesta->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=()');
        $respuesta->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $respuesta;
    }

    private function politica(string $nonce, bool $marcoPropio = false): string
    {
        $imagenes = config('plataforma.origen_imagenes');
        $script = ["'self'", "'nonce-{$nonce}'"];
        $estilo = ["'self'", "'nonce-{$nonce}'"];
        $conexion = ["'self'"];
        $fuente = ["'self'"];

        // Servidor de desarrollo de Vite: inyecta estilos desde JS, así que en
        // ese caso los estilos en línea se permiten. Solo en local: un archivo
        // public/hot olvidado en producción no debe relajar la política.
        if (app()->isLocal() && Vite::isRunningHot()) {
            $origen = rtrim((string) file_get_contents(Vite::hotFile()));
            $ws = preg_replace('#^http#', 'ws', $origen);
            $script[] = $origen;
            $estilo = ["'self'", "'unsafe-inline'", $origen];
            $conexion = array_merge($conexion, [$origen, $ws]);
            $fuente[] = $origen;
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $script),
            'style-src '.implode(' ', $estilo),
            // Mosaicos del mapa (OpenStreetMap), solo ese origen.
            "img-src 'self' data: {$imagenes} https://tile.openstreetmap.org",
            'font-src '.implode(' ', $fuente),
            'connect-src '.implode(' ', $conexion),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            $marcoPropio ? "frame-ancestors 'self'" : "frame-ancestors 'none'",
        ]);
    }
}
