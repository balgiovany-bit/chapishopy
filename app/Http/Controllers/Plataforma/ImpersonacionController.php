<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\FiltrarListadoRequest;
use App\Http\Requests\Plataforma\IniciarImpersonacionRequest;
use App\Models\Impersonacion;
use App\Models\Tienda;
use App\Servicios\Plataforma\Excepciones\ImpersonacionNoPermitida;
use App\Servicios\Plataforma\ServicioImpersonacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ImpersonacionController extends Controller
{
    public function __construct(private readonly ServicioImpersonacion $impersonaciones) {}

    public function index(FiltrarListadoRequest $request): View
    {
        $tiendaId = $request->validated('tienda');

        return view('plataforma.impersonaciones.index', [
            'impersonaciones' => Impersonacion::with(['administrador:id,nombre,email', 'tienda:id,nombre,slug', 'usuario:id,nombre,email'])
                ->when($tiendaId, fn ($q, $id) => $q->where('tienda_id', $id))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function store(IniciarImpersonacionRequest $request, Tienda $tienda): RedirectResponse
    {
        try {
            $this->impersonaciones->iniciar($request->user('plataforma'), $tienda, $request->validated('motivo'), $request);
        } catch (ImpersonacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.inicio');
    }
}
