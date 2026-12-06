<?php

namespace App\Http\Controllers\Vitrina\Concerns;

use App\Servicios\Vitrina\ServicioCarrito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * El token del carrito viaja en una cookie persistente (cifrada por Laravel,
 * HttpOnly, SameSite=Lax) y se renueva con cada cambio. La usan el carrito y
 * «Volver a comprar».
 */
trait CookieCarrito
{
    private function tokenCarrito(Request $request): ?string
    {
        $token = $request->cookie(app(ServicioCarrito::class)->nombreCookie());

        return is_string($token) ? $token : null;
    }

    private function recordarCarrito(?string $token): void
    {
        if ($token === null) {
            return;
        }

        Cookie::queue(Cookie::make(
            app(ServicioCarrito::class)->nombreCookie(),
            $token,
            ServicioCarrito::DIAS_COOKIE * 24 * 60,
            secure: config('session.secure'),
            httpOnly: true,
            sameSite: 'lax',
        ));
    }
}
