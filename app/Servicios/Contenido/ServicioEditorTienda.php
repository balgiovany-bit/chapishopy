<?php

namespace App\Servicios\Contenido;

use App\Enums\EventoAuditoria;
use App\Enums\PlantillaVitrina;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use App\Servicios\Vitrina\CacheVitrina;
use App\Servicios\Vitrina\PersonalizacionVitrina;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Página de inicio de la tienda activa armada con el editor. Nunca recibe un
 * id de tienda: todo sale del contexto. Mientras la tienda no la guarde, la
 * página se arma con la personalización de siempre (portada y secciones), así
 * que ninguna vitrina cambia sola.
 */
class ServicioEditorTienda
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioApariencia $apariencia,
        private readonly AlmacenImagenes $almacen,
        private readonly CacheVitrina $cache,
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioLimitesPlan $limites,
        private readonly ServicioMenuVitrina $menus,
    ) {}

    /** Lo que ven los compradores: solo lo que incluye el plan vigente. */
    public function paginaPublica(): PaginaInicio
    {
        $funciones = $this->limites->funcionesDe($this->contexto->tienda());

        return $this->pagina($this->apariencia->personalizacion()->limitadaA($funciones))->limitadaA($funciones);
    }

    /** Un borrador del editor, sin guardar, tal como lo verían los compradores. */
    public function vistaPrevia(mixed $bloques): PaginaInicio
    {
        return PaginaInicio::desdeArreglo($bloques, (int) $this->contexto->id())
            ->limitadaA($this->limites->funcionesDe($this->contexto->tienda()));
    }

    public function pagina(?PersonalizacionVitrina $personalizacion = null): PaginaInicio
    {
        $tiendaId = (int) $this->contexto->id();
        $guardada = PaginaInicio::desdeJson(TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->value('valor'), $tiendaId);

        return $guardada ?? $this->desdePersonalizacion($personalizacion ?? $this->apariencia->personalizacion(), $this->apariencia->actual());
    }

    public function guardar(array $bloques): PaginaInicio
    {
        $tiendaId = (int) $this->contexto->id();
        $nueva = PaginaInicio::desdeArreglo($bloques, $tiendaId);

        DB::transaction(function () use ($nueva, $tiendaId) {
            $registro = TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->lockForUpdate()->first()
                ?? new TiendaConfiguracion(['clave' => PaginaInicio::CLAVE]);
            $anterior = PaginaInicio::desdeJson($registro->valor, $tiendaId);

            $registro->valor = $nueva->aJson();
            if (! $registro->isDirty()) {
                return;
            }
            $registro->save();
            $this->cache->invalidar($tiendaId);
            $this->auditoria->registrar(EventoAuditoria::TiendaActualizada, $registro, ['seccion' => 'editor', 'secciones' => count($nueva->bloques)]);

            // Las imágenes que salieron de la página se borran del almacén. Solo las del
            // editor: el banner de la apariencia sigue siendo de la apariencia.
            $quitadas = array_diff($anterior?->imagenes() ?? [], $nueva->imagenes());
            foreach ($quitadas as $publicId) {
                if (str_starts_with($publicId, 'tiendas/'.$tiendaId.'/bloques/')) {
                    DB::afterCommit(fn () => $this->almacen->eliminar($publicId));
                }
            }
        });

        return $nueva;
    }

    /**
     * El guardado único del editor: secciones y, si vinieron, estilo y menú,
     * todo o nada. El orden de los bloqueos es siempre apariencia y después
     * página, el mismo que en cualquier otro camino que los tome a los dos.
     *
     * @param  array{datos: array<string, mixed>, cambiarLogo: bool, logo: ?string, personalizacion: array<string, mixed>}|null  $apariencia
     * @param  array<string, mixed>|null  $menu  ya validado
     */
    public function guardarTodo(array $bloques, ?array $apariencia, ?array $menu): PaginaInicio
    {
        return DB::transaction(function () use ($bloques, $apariencia, $menu) {
            if ($apariencia !== null) {
                $this->apariencia->aplicarDesdeEditor($apariencia['datos'], $apariencia['cambiarLogo'], $apariencia['logo'], $apariencia['personalizacion']);
            }
            $pagina = $this->guardar($bloques);
            if ($menu !== null) {
                $this->menus->guardar($this->contexto->tienda(), $menu);
            }

            return $pagina;
        });
    }

    public function subirImagen(UploadedFile $archivo): string
    {
        return $this->almacen->subir($archivo, 'tiendas/'.$this->contexto->id().'/bloques');
    }

    /** La portada y las secciones de siempre, traducidas a secciones del editor. */
    public function desdePersonalizacion(PersonalizacionVitrina $p, ?TiendaApariencia $apariencia): PaginaInicio
    {
        $minimalista = $apariencia?->plantilla === PlantillaVitrina::Minimalista;
        $nombre = (string) ($this->contexto->tienda()->nombre ?? '');

        $bloques = [[
            'tipo' => 'portada',
            'ajustes' => [
                'imagen' => $apariencia?->banner_public_id,
                'antetitulo' => $p->portadaAntetitulo ?? '',
                'titulo' => $p->portadaTitulo ?? $nombre,
                'subtitulo' => $p->portadaSubtitulo ?? ($minimalista ? '' : 'Encuentre lo que busca y páguelo en quetzales, con IVA incluido.'),
                'boton_texto' => $p->portadaBoton ?? ($minimalista ? 'Descubrir la colección' : 'Ver productos'),
                'alineacion' => $minimalista ? 'centro' : 'izquierda',
                'ancho' => 'caja',
                'altura' => 'media',
                'esquema' => $p->portadaEstilo === 'intensa' ? 'color' : 'tenue',
            ],
        ]];

        foreach ($p->secciones as $seccion) {
            $bloques[] = match ($seccion) {
                'ventajas' => ['tipo' => 'ventajas', 'ajustes' => [
                    'estilo' => 'tarjetas',
                    'elementos' => array_map(fn (array $v) => ['icono' => $v['icono'], 'titulo' => $v['texto'], 'texto' => ''], $p->ventajas),
                ]],
                'categorias' => ['tipo' => 'categorias'],
                'destacados' => ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Destacados', 'origen' => 'destacados']],
                'novedades' => ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Lo más nuevo', 'origen' => 'novedades']],
                'nosotros' => ['tipo' => 'texto', 'ajustes' => [
                    'titulo' => $p->nosotrosTitulo ?? 'Sobre nosotros',
                    'texto' => $p->nosotrosTexto ?? '',
                    'esquema' => 'tenue',
                ]],
            };
        }

        return PaginaInicio::desdeArreglo($bloques, (int) $this->contexto->id());
    }
}
