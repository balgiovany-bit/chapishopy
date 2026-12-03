<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarPaginaInicioRequest;
use App\Http\Requests\Panel\SubirImagenSeccionRequest;
use App\Models\Pagina;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Contenido\DatosEditorSecciones;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\Contenido\ServicioPaginas;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use App\Servicios\Vitrina\Bloques\PreparadorPagina;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Throwable;

/**
 * Editor visual de una página secundaria armada con secciones. El mismo
 * editor de la página de inicio; permisos por PaginaPolicy en las rutas.
 * Una página de texto simple no tiene editor de secciones (404).
 */
class PaginaSeccionesController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioPaginas $paginas,
        private readonly DatosEditorSecciones $datosEditor,
        private readonly ServicioLimitesPlan $limites,
    ) {}

    public function edit(Pagina $pagina): View
    {
        abort_unless($pagina->conSecciones(), 404);
        $tienda = $this->contexto->tienda();

        return view('panel.editor.edit', [
            'tienda' => $tienda,
            'subtitulo' => 'Página: '.$pagina->titulo,
            'volver' => route('panel.paginas.index'),
            'datosEditor' => $this->datosEditor->para($tienda, $this->secciones($pagina), [
                'guardar' => route('panel.paginas.secciones.update', $pagina),
                'vistaPrevia' => route('panel.paginas.secciones.vista-previa', $pagina),
                'imagenes' => route('panel.paginas.secciones.imagenes', $pagina),
            ], paginaSecundaria: true),
            'urlVitrina' => route('vitrina.pagina', [PorSegmentoRuta::PARAMETRO => $tienda->slug, 'pagina' => $pagina->slug]),
        ]);
    }

    public function update(GuardarPaginaInicioRequest $request, Pagina $pagina): JsonResponse
    {
        abort_unless($pagina->conSecciones(), 404);
        $guardada = $this->paginas->guardarSecciones($pagina, $request->bloques());

        return response()->json([
            'mensaje' => $pagina->publicada
                ? 'Cambios publicados. Sus compradores ya ven la página.'
                : 'Cambios guardados. La página está en borrador: publíquela desde «Páginas» cuando esté lista.',
            'bloques' => $guardada->aArreglo()['bloques'],
            'imagenes' => $this->datosEditor->miniaturas($guardada),
        ]);
    }

    /** El borrador pintado como la vitrina real, sin guardarlo. */
    public function vistaPrevia(GuardarPaginaInicioRequest $request, Pagina $pagina, PreparadorPagina $preparador): View
    {
        abort_unless($pagina->conSecciones(), 404);
        $tienda = $this->contexto->tienda();
        $this->datosEditor->prepararVistaPrevia($tienda);
        $borrador = PaginaInicio::desdeArreglo($request->bloques(), $tienda->id)->limitadaA($this->limites->funcionesDe($tienda));

        return view('vitrina.pagina', $preparador->preparar($borrador, $tienda) + [
            'pagina' => $pagina,
            'html' => null,
            'vistaPrevia' => true,
        ]);
    }

    public function subirImagen(SubirImagenSeccionRequest $request, Pagina $pagina, ServicioEditorTienda $editor, AlmacenImagenes $almacen): JsonResponse
    {
        abort_unless($pagina->conSecciones(), 404);

        try {
            $publicId = $editor->subirImagen($request->file('imagen'));
        } catch (Throwable $error) {
            report($error);

            return response()->json(['mensaje' => 'No pudimos subir la imagen. Intente de nuevo en unos minutos.'], 503);
        }

        return response()->json(['public_id' => $publicId, 'url' => $almacen->url($publicId, 800)]);
    }

    private function secciones(Pagina $pagina): PaginaInicio
    {
        return PaginaInicio::desdeJson($pagina->secciones, (int) $this->contexto->id())
            ?? PaginaInicio::desdeArreglo([], (int) $this->contexto->id());
    }
}
