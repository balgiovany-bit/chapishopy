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
        $menu = $this->desdeFormulario($datos);

        TiendaConfiguracion::updateOrCreate(
            ['clave' => MenuVitrina::CLAVE],
            ['valor' => json_encode($menu->aArreglo(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
        );

        $this->cache->invalidar($tienda->id);
    }

    /**
     * El menú tal como lo llena el formulario (renglones con destino o «otro»
     * y su enlace). Tolera datos sin validar, como los del borrador de la
     * vista previa: lo que no es texto se descarta y MenuVitrina normaliza el
     * resto contra sus listas.
     */
    public function desdeFormulario(array $datos): MenuVitrina
    {
        $texto = fn (mixed $valor): string => is_string($valor) ? $valor : '';
        $filas = is_array($datos['elementos'] ?? null) ? array_values($datos['elementos']) : [];

        return MenuVitrina::desdeArreglo([
            'modo' => $texto($datos['modo'] ?? null),
            'estilo' => $texto($datos['estilo'] ?? null),
            'elementos' => array_map(fn (mixed $fila) => is_array($fila) ? [
                'texto' => $texto($fila['texto'] ?? null),
                'enlace' => $this->enlaceDe($texto($fila['destino'] ?? null), $texto($fila['url'] ?? null)),
            ] : [], array_slice($filas, 0, MenuVitrina::MAXIMO * 2)),
            'boton' => [
                'texto' => $texto($datos['boton_texto'] ?? null),
                'enlace' => $this->enlaceDe($texto($datos['boton_destino'] ?? null), $texto($datos['boton_url'] ?? null)),
            ],
        ]);
    }

    /**
     * Lo que muestra la vitrina. Los destinos se resuelven con el ámbito de la
     * tienda: una categoría borrada, apagada o de otra tienda no da enlace y
     * su renglón no aparece. Con $borrador (vista previa del editor) se
     * muestra ese en vez del guardado.
     *
     * @return array{propio: bool, estilo: string, elementos: list<array{texto: string, url: string, externo: bool}>, boton: array{texto: string, url: string, externo: bool}|null}
     */
    public function paraVitrina(Tienda $tienda, ?MenuVitrina $borrador = null): array
    {
        $menu = $borrador ?? $this->actual();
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
