<?php

namespace App\Http\Controllers\Panel;

use App\Enums\CategoriaSolicitud;
use App\Http\Controllers\Controller;
use App\Http\Requests\MensajeSoporteRequest;
use App\Http\Requests\Panel\SolicitudSoporteRequest;
use App\Models\SolicitudSoporte;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\ServicioSoporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Soporte y quejas desde el panel. La lista sale de la relación de la tienda
 * activa; el detalle lo protege SolicitudSoportePolicy (otra tienda: 403).
 */
class SoporteController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioSoporte $soporte,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', SolicitudSoporte::class);

        return view('panel.soporte.index', [
            'solicitudes' => $this->contexto->tienda()->solicitudesSoporte()
                ->latest('ultima_actividad_at')->latest('id')
                ->paginate(20, ['id', 'tienda_id', 'origen', 'categoria', 'estado', 'asunto', 'nombre_contacto', 'ultima_actividad_at', 'created_at']),
        ]);
    }

    /** Temas que llegan de los botones del panel (?tema=...). Lo demás se ignora: nada de texto libre desde la URL. */
    private const TEMAS = [
        'renovar' => [CategoriaSolicitud::CambioCuenta, 'Quiero renovar mi plan'],
        'cambiar-plan' => [CategoriaSolicitud::CambioCuenta, 'Quiero cambiar de plan'],
    ];

    public function create(Request $request): View
    {
        $this->authorize('create', SolicitudSoporte::class);
        [$categoria, $asunto] = self::TEMAS[(string) $request->query('tema')] ?? [null, null];

        return view('panel.soporte.create', [
            'categorias' => CategoriaSolicitud::deComercio(),
            'categoriaElegida' => $categoria?->value,
            'asuntoElegido' => $asunto,
        ]);
    }

    public function store(SolicitudSoporteRequest $request): RedirectResponse
    {
        $this->authorize('create', SolicitudSoporte::class);
        $solicitud = $this->soporte->abrirDesdeComercio($this->contexto->tienda(), $request->user(), $request->validated());

        return redirect()->route('panel.soporte.show', $solicitud)->with('exito', 'Solicitud enviada. El equipo le responderá aquí.');
    }

    public function show(SolicitudSoporte $solicitud): View
    {
        $this->authorize('view', $solicitud);
        $solicitud->load('pedido:id,tienda_id,numero');

        return view('panel.soporte.show', [
            'solicitud' => $solicitud,
            // Las notas internas del equipo nunca salen de la plataforma.
            'mensajes' => $solicitud->mensajes()->where('interno', false)->orderBy('id')->get(),
        ]);
    }

    public function responder(MensajeSoporteRequest $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $this->authorize('responder', $solicitud);
        $usuario = $request->user();
        $this->soporte->responder($solicitud, 'comercio', $usuario->id, $usuario->name, $request->validated('mensaje'));

        return redirect()->route('panel.soporte.show', $solicitud)->with('exito', 'Mensaje enviado.');
    }
}
