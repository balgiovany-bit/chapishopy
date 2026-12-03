<?php

namespace App\View\Composers;

use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioMenuVitrina;
use App\Servicios\Vitrina\CacheVitrina;
use App\Servicios\Vitrina\CatalogoVitrina;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\UbicacionesVitrina;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Datos que todas las páginas de la vitrina muestran en su encabezado y pie:
 * categorías, menú, páginas de contenido y unidades en el carrito. Los tres
 * primeros salen del caché de la vitrina; leer el carrito nunca lo crea.
 */
class CompositorVitrina
{
    /**
     * Atributo de la petición con el borrador del editor de la tienda
     * (['menu' => MenuVitrina, 'mostrarUbicaciones' => bool]). Solo lo pone la
     * vista previa del panel; la vitrina pública nunca lo tiene.
     */
    public const BORRADOR = 'vitrina.borrador_editor';

    public function __construct(
        private readonly CatalogoVitrina $catalogo,
        private readonly ServicioCarrito $carritos,
        private readonly Request $request,
        private readonly ContextoTienda $contexto,
        private readonly ServicioMenuVitrina $menus,
        private readonly CacheVitrina $cache,
        private readonly UbicacionesVitrina $ubicaciones,
    ) {}

    public function compose(View $vista): void
    {
        $token = $this->request->cookie($this->carritos->nombreCookie());
        $borrador = $this->request->attributes->get(self::BORRADOR);
        $menu = is_array($borrador)
            ? $this->menus->paraVitrina($this->contexto->tienda(), $borrador['menu'] ?? null)
            : $this->cache->recordar($this->contexto->id(), 'menu', fn () => $this->menus->paraVitrina($this->contexto->tienda()));
        // «Nuestras ubicaciones» va al final del menú de arriba, no solo en el pie. Sin caché: la
        // ubicación y las tiendas físicas se editan fuera de lo que invalida el caché de la vitrina.
        $menu['extras'] = $this->ubicaciones->hay($this->contexto->tienda(), is_array($borrador) ? ($borrador['mostrarUbicaciones'] ?? null) : null)
            ? [['texto' => 'Ubicaciones', 'url' => route('vitrina.ubicaciones'), 'externo' => false]]
            : [];

        $vista->with([
            'categoriasNav' => $this->catalogo->categorias(),
            'paginasNav' => $this->catalogo->paginas(),
            'menuNav' => $menu,
            'unidadesCarrito' => $this->carritos->unidades(is_string($token) ? $token : null),
        ]);
    }
}
