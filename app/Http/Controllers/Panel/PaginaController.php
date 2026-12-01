<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarPaginaRequest;
use App\Http\Requests\Panel\VistaPreviaPaginaRequest;
use App\Models\Pagina;
use App\Servicios\Contenido\RenderizadorMarkdown;
use App\Servicios\Contenido\ServicioPaginas;
use App\Servicios\Excepciones\ReglaContenido;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Páginas de contenido de la vitrina: Quiénes somos, Envíos, Cambios y devoluciones... */
class PaginaController extends Controller
{
    private const CAMPOS = ['titulo', 'slug', 'modo', 'contenido', 'publicada', 'orden', 'meta_titulo', 'meta_descripcion'];

    public function __construct(private readonly ServicioPaginas $paginas) {}

    public function index(): View
    {
        return view('panel.paginas.index', [
            'paginas' => Pagina::orderBy('orden')->orderBy('titulo')
                ->get(['id', 'tienda_id', 'titulo', 'slug', 'secciones', 'publicada', 'orden', 'updated_at']),
            'maximo' => Pagina::MAXIMO_POR_TIENDA,
        ]);
    }

    public function create(): View
    {
        return view('panel.paginas.form', ['pagina' => new Pagina(['publicada' => true, 'orden' => 0])]);
    }

    public function store(GuardarPaginaRequest $request): RedirectResponse
    {
        try {
            $pagina = $this->paginas->crear($request->safe()->only(self::CAMPOS));
        } catch (ReglaContenido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Con secciones se va directo al editor visual a armarla.
        return $pagina->conSecciones()
            ? redirect()->route('panel.paginas.secciones.edit', $pagina)->with('exito', "Página «{$pagina->titulo}» creada. Agregue sus secciones.")
            : redirect()->route('panel.paginas.edit', $pagina)->with('exito', "Página «{$pagina->titulo}» creada.");
    }

    public function edit(Pagina $pagina): View
    {
        return view('panel.paginas.form', ['pagina' => $pagina]);
    }

    public function update(GuardarPaginaRequest $request, Pagina $pagina): RedirectResponse
    {
        try {
            $this->paginas->actualizar($pagina, $request->safe()->only(self::CAMPOS));
        } catch (ReglaContenido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.paginas.edit', $pagina)->with('exito', 'Página guardada.');
    }

    /** Se abre en otra pestaña con el mismo renderizador de la vitrina. */
    public function vistaPrevia(VistaPreviaPaginaRequest $request, RenderizadorMarkdown $markdown): View
    {
        return view('panel.paginas.vista-previa', [
            'titulo' => $request->validated('titulo') ?: 'Sin título',
            'html' => $markdown->html($request->validated('contenido')),
        ]);
    }

    public function destroy(Pagina $pagina): RedirectResponse
    {
        $this->paginas->eliminar($pagina);

        return redirect()->route('panel.paginas.index')->with('exito', 'Página eliminada.');
    }
}
