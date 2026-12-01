<?php

namespace App\Servicios\Contenido;

use App\Models\Categoria;
use App\Models\Pagina;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Servicios\Vitrina\Bloques\ResolutorEnlaces;
use App\Servicios\Vitrina\CacheVitrina;
use App\Servicios\Vitrina\MenuVitrina;

/**
 * Menú del encabezado de la vitrina de la tienda activa: leerlo, guardarlo y
 * convertirlo en enlaces listos para mostrar.
 */
class ServicioMenuVitrina
{
    public function __construct(private readonly CacheVitrina $cache) {}

    public function actual(): MenuVitrina
    {
        return MenuVitrina::desdeJson(TiendaConfiguracion::where('clave', MenuVitrina::CLAVE)->value('valor'));
    }

    /**
     * @param  array{modo: string, estilo: string, elementos?: list<array{texto?: ?string, destino?: ?string, url?: ?string}>, boton_texto?: ?string, boton_destino?: ?string, boton_url?: ?string}  $datos
     */
    public function guardar(Tienda $tienda, array $datos): void
    {
        $menu = MenuVitrina::desdeArreglo([
            'modo' => $datos['modo'],
            'estilo' => $datos['estilo'],
            'elementos' => array_map(fn (array $fila) => [
                'texto' => $fila['texto'] ?? '',
                'enlace' => $this->enlaceDe($fila['destino'] ?? null, $fila['url'] ?? null),
            ], $datos['elementos'] ?? []),
            'boton' => [
                'texto' => $datos['boton_texto'] ?? '',
                'enlace' => $this->enlaceDe($datos['boton_destino'] ?? null, $datos['boton_url'] ?? null),
            ],
        ]);

        TiendaConfiguracion::updateOrCreate(
            ['clave' => MenuVitrina::CLAVE],
            ['valor' => json_encode($menu->aArreglo(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
        );

        $this->cache->invalidar($tienda->id);
    }

    /**
     * Lo que muestra la vitrina. Los destinos se resuelven con el ámbito de la
     * tienda: una categoría borrada, apagada o de otra tienda no da enlace y
     * su renglón no aparece.
     *
     * @return array{propio: bool, estilo: string, elementos: list<array{texto: string, url: string, externo: bool}>, boton: array{texto: string, url: string, externo: bool}|null}
     */
    public function paraVitrina(Tienda $tienda): array
    {
        $menu = $this->actual();
        $todos = [...$menu->elementos, ...($menu->boton ? [$menu->boton] : [])];
        $resolutor = new ResolutorEnlaces(array_column($todos, 'enlace'), $tienda);

        $resolver = function (array $elemento) use ($resolutor): ?array {
            $url = $resolutor->url($elemento['enlace']);

            return $url === null ? null : ['texto' => $elemento['texto'], 'url' => $url, 'externo' => $resolutor->esExterno($elemento['enlace'])];
        };

        return [
            'propio' => $menu->propio,
            'estilo' => $menu->estilo,
            'elementos' => $menu->propio ? array_values(array_filter(array_map($resolver, $menu->elementos))) : [],
            'boton' => $menu->boton ? $resolver($menu->boton) : null,
        ];
    }

    /**
     * Destinos que el dueño puede elegir, agrupados como en el editor.
     *
     * @return array<string, array<string, string>>
     */
    public function destinos(): array
    {
        return [
            'Su tienda' => [
                'inicio' => 'Página de inicio',
                'catalogo' => 'Todos los productos',
                'ofertas' => 'Productos en oferta',
                'whatsapp' => 'Escribir por WhatsApp',
            ],
            'Categorías' => Categoria::orderBy('nombre')->get(['id', 'tienda_id', 'nombre'])
                ->mapWithKeys(fn (Categoria $c) => ['categoria:'.$c->id => $c->nombre])->all(),
            'Páginas' => Pagina::orderBy('titulo')->get(['id', 'tienda_id', 'titulo'])
                ->mapWithKeys(fn (Pagina $p) => ['pagina:'.$p->id => $p->titulo])->all(),
            'Otro' => ['otro' => 'Otro sitio (pegue el enlace)'],
        ];
    }

    /** Convierte lo elegido en el formulario al formato guardado: un destino de la lista o el enlace https. */
    public function enlaceDe(?string $destino, ?string $url): string
    {
        return $destino === 'otro' ? (string) $url : (string) $destino;
    }
}
