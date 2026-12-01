<?php

namespace App\View\Composers;

use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioMenuVitrina;
use App\Servicios\Vitrina\CacheVitrina;
use App\Servicios\Vitrina\CatalogoVitrina;
use App\Servicios\Vitrina\ServicioCarrito;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Datos que todas las páginas de la vitrina muestran en su encabezado y pie:
 * categorías, menú, páginas de contenido y unidades en el carrito. Los tres
 * primeros salen del caché de la vitrina; leer el carrito nunca lo crea.
 */
class CompositorVitrina
{
    public function __construct(
        private readonly CatalogoVitrina $catalogo,
        private readonly ServicioCarrito $carritos,
        private readonly Request $request,
        private readonly ContextoTienda $contexto,
        private readonly ServicioMenuVitrina $menus,
        private readonly CacheVitrina $cache,
    ) {}

    public function compose(View $vista): void
    {
        $token = $this->request->cookie($this->carritos->nombreCookie());

        $vista->with([
            'categoriasNav' => $this->catalogo->categorias(),
            'paginasNav' => $this->catalogo->paginas(),
            'menuNav' => $this->cache->recordar($this->contexto->id(), 'menu', fn () => $this->menus->paraVitrina($this->contexto->tienda())),
            'unidadesCarrito' => $this->carritos->unidades(is_string($token) ? $token : null),
        ]);
    }
}
