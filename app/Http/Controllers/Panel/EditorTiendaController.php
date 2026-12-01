<?php

namespace App\Http\Controllers\Panel;

use App\Enums\FuncionPlan;
use App\Http\Controllers\Controller;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Requests\Panel\GuardarPaginaInicioRequest;
use App\Http\Requests\Panel\SubirImagenSeccionRequest;
use App\Models\Categoria;
use App\Models\Pagina;
use App\Models\Producto;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\Bloques\Disenos;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use App\Servicios\Vitrina\Bloques\NormalizadorBloques;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use App\Servicios\Vitrina\Bloques\PreparadorPagina;
use App\Servicios\Vitrina\CatalogoVitrina;
use App\Servicios\Vitrina\EnlaceWhatsApp;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View as Vistas;
use Illuminate\View\View;
use Throwable;

/**
 * Editor de la página de inicio de la tienda activa (solo el dueño, lo decide
 * la policy). Nunca recibe un id de tienda: todo sale del contexto.
 */
class EditorTiendaController extends Controller
{
    /** Productos que el selector del editor ofrece para «elegidos por usted». */
    private const PRODUCTOS_EN_SELECTOR = 500;

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioEditorTienda $editor,
        private readonly ServicioLimitesPlan $limites,
        private readonly AlmacenImagenes $almacen,
    ) {}

    public function edit(): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);
        $pagina = $this->editor->pagina();
        $funciones = $this->limites->funcionesDe($tienda);
        $tema = TemaVitrina::desde($tienda->apariencia()->first());

        return view('panel.editor.edit', [
            'tienda' => $tienda,
            'datosEditor' => [
                'bloques' => $pagina->aArreglo()['bloques'],
                'esquema' => EsquemaBloques::tipos(),
                'defectos' => collect(EsquemaBloques::tipos())->map(fn ($t, string $tipo) => EsquemaBloques::ajustesPorDefecto($tipo))->all(),
                'elementos' => collect(EsquemaBloques::tipos())->map(fn (array $t) => collect($t['campos'])
                    ->filter(fn (array $campo) => $campo['tipo'] === 'lista')
                    ->map(fn (array $campo) => (new NormalizadorBloques(0))->elemento($campo['campos']))
                    ->all())->all(),
                'colores' => ['primario' => $tema->primario, 'secundario' => $tema->secundario],
                'esquemas' => EsquemaBloques::ESQUEMAS,
                'iconos' => EsquemaBloques::ICONOS,
                'maximo' => EsquemaBloques::MAXIMO_BLOQUES,
                'maximoBasico' => EsquemaBloques::MAXIMO_BLOQUES_PLAN_BASICO,
                'avanzadas' => in_array(FuncionPlan::SeccionesPortada, $funciones, true),
                'redes' => in_array(FuncionPlan::RedesYWhatsApp, $funciones, true),
                'tieneWhatsApp' => EnlaceWhatsApp::para($tienda, '') !== null,
                'disenos' => collect(Disenos::todos())->map(fn (array $d, string $clave) => [
                    'nombre' => $d['nombre'],
                    'descripcion' => $d['descripcion'],
                    'bloques' => Disenos::bloques($clave),
                ])->all(),
                'categorias' => Categoria::orderBy('nombre')->get(['id', 'tienda_id', 'nombre'])->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre])->all(),
                'paginas' => Pagina::orderBy('titulo')->get(['id', 'tienda_id', 'titulo'])->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->titulo])->all(),
                'productos' => Producto::orderBy('nombre')->limit(self::PRODUCTOS_EN_SELECTOR)->get(['id', 'tienda_id', 'nombre'])->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre])->all(),
                'imagenes' => $this->urlsDe($pagina),
                'urls' => [
                    'guardar' => route('panel.editor.update'),
                    'vistaPrevia' => route('panel.editor.vista-previa'),
                    'imagenes' => route('panel.editor.imagenes'),
                ],
            ],
            'urlVitrina' => route('vitrina.portada', [PorSegmentoRuta::PARAMETRO => $tienda->slug]),
        ]);
    }

    public function update(GuardarPaginaInicioRequest $request): JsonResponse
    {
        $this->authorize('update', $this->contexto->tienda());
        $pagina = $this->editor->guardar($request->bloques());

        return response()->json([
            'mensaje' => 'Cambios publicados. Sus compradores ya ven la nueva página.',
            'bloques' => $pagina->aArreglo()['bloques'],
            'imagenes' => $this->urlsDe($pagina),
        ]);
    }

    /** El borrador del editor pintado como la vitrina real, sin guardarlo. */
    public function vistaPrevia(GuardarPaginaInicioRequest $request, ServicioApariencia $apariencia, PreparadorPagina $preparador, CatalogoVitrina $catalogo): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        // Lo mismo que hace tienda.publica para la vitrina, con la tienda del panel.
        $tienda->load('apariencia');
        Vistas::share('tiendaPublica', $tienda);
        Vistas::share('tema', TemaVitrina::desde($tienda->apariencia, $apariencia->personalizacion(), $this->limites->funcionesDe($tienda)));
        URL::defaults([PorSegmentoRuta::PARAMETRO => $tienda->slug]);
        // En la petición original, no en la copia del Form Request: es la que lee CabecerasSeguridad.
        app('request')->attributes->set(CabecerasSeguridad::PERMITIR_MARCO_PROPIO, true);

        return view('vitrina.portada', $preparador->preparar($this->editor->vistaPrevia($request->bloques()), $tienda) + [
            'hayProductos' => $catalogo->hayProductos(),
            'vistaPrevia' => true,
        ]);
    }

    public function subirImagen(SubirImagenSeccionRequest $request): JsonResponse
    {
        $this->authorize('update', $this->contexto->tienda());

        try {
            $publicId = $this->editor->subirImagen($request->file('imagen'));
        } catch (Throwable $error) {
            report($error);

            return response()->json(['mensaje' => 'No pudimos subir la imagen. Intente de nuevo en unos minutos.'], 503);
        }

        return response()->json(['public_id' => $publicId, 'url' => $this->almacen->url($publicId, 800)]);
    }

    /** @return array<string, string> public_id => URL de miniatura, para el editor */
    private function urlsDe(PaginaInicio $pagina): array
    {
        return collect($pagina->imagenes())->mapWithKeys(fn (string $id) => [$id => $this->almacen->url($id, 400)])->all();
    }
}
