<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarEditorTiendaRequest;
use App\Http\Requests\Panel\QuitarFondoLogoRequest;
use App\Http\Requests\Panel\SubirImagenSeccionRequest;
use App\Http\Requests\Panel\VistaPreviaEditorRequest;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Contenido\DatosEditorSecciones;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\Vitrina\Bloques\PreparadorPagina;
use App\Servicios\Vitrina\CatalogoVitrina;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Editor de la página de inicio de la tienda activa (solo el dueño, lo decide
 * la policy). Nunca recibe un id de tienda: todo sale del contexto.
 */
class EditorTiendaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioEditorTienda $editor,
        private readonly AlmacenImagenes $almacen,
        private readonly DatosEditorSecciones $datosEditor,
        private readonly ServicioApariencia $apariencia,
    ) {}

    /** Pestañas del editor de la página de inicio. Apariencia y Menú abren la suya. */
    public const PESTANAS = ['secciones', 'estilo', 'logo', 'menu', 'pie', 'ficha'];

    public function edit(Request $request): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);
        $pestana = $request->query('pestana');

        return view('panel.editor.edit', [
            'pestanaInicial' => in_array($pestana, self::PESTANAS, true) ? $pestana : 'secciones',
            'ajustesTienda' => $this->datosEditor->ajustesTienda($tienda),
            'tienda' => $tienda,
            'subtitulo' => 'Página de inicio',
            'datosEditor' => $this->datosEditor->para($tienda, $this->editor->pagina(), [
                'guardar' => route('panel.editor.update'),
                'vistaPrevia' => route('panel.editor.vista-previa'),
                'imagenes' => route('panel.editor.imagenes'),
                'logo' => route('panel.editor.logo'),
            ]),
            'urlVitrina' => route('vitrina.portada', [PorSegmentoRuta::PARAMETRO => $tienda->slug]),
        ]);
    }

    public function update(GuardarEditorTiendaRequest $request): JsonResponse
    {
        $this->authorize('update', $this->contexto->tienda());
        $pagina = $this->editor->guardarTodo($request->bloques(), $request->apariencia(), $request->menu());

        return response()->json([
            'mensaje' => 'Cambios guardados. Sus compradores ya los ven.',
            'bloques' => $pagina->aArreglo()['bloques'],
            'imagenes' => $this->datosEditor->miniaturas($pagina),
        ]);
    }

    /** El borrador del editor pintado como la vitrina real, sin guardarlo. */
    public function vistaPrevia(VistaPreviaEditorRequest $request, PreparadorPagina $preparador, CatalogoVitrina $catalogo): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);
        $this->datosEditor->prepararVistaPrevia($tienda, $request->borrador());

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

    /** El logo se sube al elegirlo, sin aplicarlo: la tienda lo usa al guardar el editor. */
    public function subirLogo(SubirImagenSeccionRequest $request): JsonResponse
    {
        $this->authorize('update', $this->contexto->tienda());

        try {
            $publicId = $this->apariencia->subirLogo($request->file('imagen'));
        } catch (Throwable $error) {
            report($error);

            return response()->json(['mensaje' => 'No pudimos subir el logo. Intente de nuevo en unos minutos.'], 503);
        }

        return response()->json([
            'public_id' => $publicId,
            'url' => $this->almacen->url($publicId, 800),
            'grande' => $this->almacen->url($publicId, 1600),
        ]);
    }

    /** Copia del logo sin su fondo liso; se aplica al guardar, como una subida. */
    public function quitarFondoLogo(QuitarFondoLogoRequest $request): JsonResponse
    {
        try {
            $publicId = $this->apariencia->quitarFondoLogo($request->validated('logo'));
        } catch (Throwable $error) {
            report($error);

            return response()->json(['mensaje' => 'No pudimos quitar el fondo. Intente de nuevo en unos minutos.'], 503);
        }

        if ($publicId === null) {
            return response()->json(['mensaje' => 'El fondo de su logo no es de un solo color, así que no lo podemos quitar sin dañarlo. Súbalo en PNG con fondo transparente.'], 422);
        }

        return response()->json([
            'public_id' => $publicId,
            'url' => $this->almacen->url($publicId, 800),
            'grande' => $this->almacen->url($publicId, 1600),
        ]);
    }
}
