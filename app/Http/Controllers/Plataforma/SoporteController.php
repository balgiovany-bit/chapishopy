<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\CategoriaSolicitud;
use App\Enums\EstadoSolicitud;
use App\Enums\PrioridadSolicitud;
use App\Enums\RolPlataforma;
use App\Http\Controllers\Controller;
use App\Http\Requests\MensajeSoporteRequest;
use App\Http\Requests\Plataforma\ActualizarSolicitudRequest;
use App\Http\Requests\Plataforma\FiltrarSoporteRequest;
use App\Models\AdministradorPlataforma;
use App\Models\SolicitudSoporte;
use App\Servicios\Plataforma\ServicioSoporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Bandeja de soporte de la plataforma: todas las solicitudes de todas las
 * tiendas (registro de plataforma). Ver es de todo el equipo; responder y
 * cambiar estado, de quien tiene el permiso de soporte.
 */
class SoporteController extends Controller
{
    public function __construct(private readonly ServicioSoporte $soporte) {}

    public function index(FiltrarSoporteRequest $request): View
    {
        $filtros = $request->validated();

        return view('plataforma.soporte.index', [
            'solicitudes' => $this->soporte->bandeja($filtros, $request->user('plataforma')),
            'filtros' => $filtros,
            'estados' => EstadoSolicitud::cases(),
            'categorias' => CategoriaSolicitud::cases(),
            'sinAsignar' => $this->soporte->pendientesSinAsignar(),
        ]);
    }

    public function show(SolicitudSoporte $solicitud): View
    {
        $solicitud->load(['tienda:id,nombre,slug', 'asignado:id,nombre', 'pedido:id,tienda_id,numero']);

        return view('plataforma.soporte.show', [
            'solicitud' => $solicitud,
            'mensajes' => $solicitud->mensajes()->orderBy('id')->get(),
            'estados' => EstadoSolicitud::cases(),
            'prioridades' => PrioridadSolicitud::cases(),
            'equipo' => AdministradorPlataforma::where('activo', true)
                ->whereIn('rol', [RolPlataforma::Superadministrador, RolPlataforma::Soporte])
                ->orderBy('nombre')->get(['id', 'nombre', 'rol']),
        ]);
    }

    public function responder(MensajeSoporteRequest $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $yo = $request->user('plataforma');
        $interno = (bool) $request->validated('interno');
        $this->soporte->responder($solicitud, 'plataforma', $yo->id, $yo->nombre, $request->validated('mensaje'), $interno);

        return redirect()->route('plataforma.soporte.show', $solicitud)->with('exito', $interno ? 'Nota interna guardada.' : 'Respuesta enviada.');
    }

    public function update(ActualizarSolicitudRequest $request, SolicitudSoporte $solicitud): RedirectResponse
    {
        $this->soporte->actualizar($solicitud, $request->validated());

        return redirect()->route('plataforma.soporte.show', $solicitud)->with('exito', 'Solicitud actualizada.');
    }
}
