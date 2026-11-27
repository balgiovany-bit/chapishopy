<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\PlanRequest;
use App\Models\Plan;
use App\Servicios\Plataforma\ServicioPlanes;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Catálogo de planes. Verlo es de todo el equipo; editarlo, del superadministrador. */
class PlanController extends Controller
{
    public function __construct(private readonly ServicioPlanes $planes) {}

    public function index(): View
    {
        return view('plataforma.planes.index', [
            'planes' => Plan::withCount('suscripciones')->orderBy('orden')->orderBy('precio_mensual')->get(),
        ]);
    }

    public function create(): View
    {
        return view('plataforma.planes.formulario', ['plan' => null]);
    }

    public function store(PlanRequest $request): RedirectResponse
    {
        $plan = $this->planes->crear($request->validated());

        return redirect()->route('plataforma.planes.index')->with('exito', "Plan {$plan->nombre} creado.");
    }

    public function edit(Plan $plan): View
    {
        return view('plataforma.planes.formulario', ['plan' => $plan]);
    }

    public function update(PlanRequest $request, Plan $plan): RedirectResponse
    {
        $this->planes->actualizar($plan, $request->validated());

        return redirect()->route('plataforma.planes.index')->with('exito', "Plan {$plan->nombre} actualizado. Aplica de inmediato a sus tiendas.");
    }
}
