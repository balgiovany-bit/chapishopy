<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoEnvioCampana;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarCampanaRequest;
use App\Models\Campana;
use App\Models\Categoria;
use App\Servicios\Correos\ServicioCampanas;
use App\Servicios\Excepciones\ReglaCampana;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Campañas por correo de la tienda activa. Las reglas viven en ServicioCampanas. */
class CampanaController extends Controller
{
    public function __construct(private readonly ServicioCampanas $campanas) {}

    public function index(Request $request): View
    {
        return view('panel.campanas.index', [
            'campanas' => Campana::select(['id', 'tienda_id', 'asunto', 'estado', 'enviada_at', 'created_at'])
                ->withCount(['envios', 'envios as enviados_count' => fn ($envios) => $envios->where('estado', EstadoEnvioCampana::Enviado)])
                ->latest('id')
                ->paginate(20),
            'disponible' => $this->campanas->disponible($request->user()->tienda),
            'destinatarios' => $this->campanas->destinatarios(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Campana(['boton_destino' => 'portada', 'boton_texto' => 'Ver la tienda']));
    }

    public function store(GuardarCampanaRequest $request): RedirectResponse
    {
        try {
            $campana = $this->campanas->guardar(null, $request->datosCampana(), $request->user());
        } catch (ReglaCampana $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.campanas.show', $campana)->with('exito', 'Campaña guardada. Revísela y envíese una prueba antes de mandarla.');
    }

    public function show(Campana $campana): View
    {
        $campana->load('categoria:id,tienda_id,nombre,slug');
        $campana->loadCount(collect(EstadoEnvioCampana::cases())->mapWithKeys(fn (EstadoEnvioCampana $estado) => [
            'envios as '.$estado->value => fn ($envios) => $envios->where('estado', $estado),
        ])->all());

        return view('panel.campanas.show', [
            'campana' => $campana,
            'destinatarios' => $this->campanas->destinatarios(),
            'enviadasEsteMes' => $this->campanas->enviadasEsteMes(),
            'porMes' => (int) config('plataforma.campanas.por_mes'),
        ]);
    }

    public function edit(Campana $campana): View|RedirectResponse
    {
        if (! $campana->editable()) {
            return redirect()->route('panel.campanas.show', $campana);
        }

        return $this->formulario($campana);
    }

    public function update(GuardarCampanaRequest $request, Campana $campana): RedirectResponse
    {
        try {
            $this->campanas->guardar($campana, $request->datosCampana(), $request->user());
        } catch (ReglaCampana $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.campanas.show', $campana)->with('exito', 'Cambios guardados.');
    }

    public function prueba(Request $request, Campana $campana): RedirectResponse
    {
        $this->campanas->enviarPrueba($campana, $request->user());

        return back()->with('exito', 'Le enviamos la prueba a '.$request->user()->email.'. Puede tardar unos minutos.');
    }

    public function enviar(Request $request, Campana $campana): RedirectResponse
    {
        try {
            $this->campanas->enviar($campana, $request->user());
        } catch (ReglaCampana $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.campanas.show', $campana)->with('exito', 'La campaña se está enviando. Los correos salen por tandas.');
    }

    private function formulario(Campana $campana): View
    {
        return view('panel.campanas.form', [
            'campana' => $campana,
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'tienda_id', 'nombre']),
        ]);
    }
}
