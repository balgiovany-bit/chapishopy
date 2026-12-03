<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\MetodoCobro;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\AnularCobroRequest;
use App\Http\Requests\Plataforma\CobroSuscripcionRequest;
use App\Models\CobroSuscripcion;
use App\Models\Tienda;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Finanzas\ServicioFinanzas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Cobros de suscripción: lo que de verdad entró. Se registran y se anulan; no se editan ni se borran. */
class CobroSuscripcionController extends Controller
{
    public function __construct(private readonly ServicioFinanzas $finanzas) {}

    public function index(): View
    {
        return view('plataforma.finanzas.cobros', [
            'cobros' => CobroSuscripcion::with(['tienda:id,nombre,slug', 'plan:id,nombre', 'registradoPor:id,nombre'])
                ->latest('cobrado_el')->latest('id')->paginate(20),
            'tiendas' => Tienda::whereNotIn('slug', DatosDemostracion::slugs())->orderBy('nombre')->get(['id', 'nombre', 'slug']),
            'metodos' => MetodoCobro::cases(),
        ]);
    }

    public function store(CobroSuscripcionRequest $request): RedirectResponse
    {
        $this->finanzas->registrarCobro($request->validated(), $request->user('plataforma'));

        return redirect()->route('plataforma.finanzas.cobros.index')->with('exito', 'Cobro registrado. Ya suma al balance del mes.');
    }

    public function anular(AnularCobroRequest $request, CobroSuscripcion $cobro): RedirectResponse
    {
        $this->finanzas->anularCobro($cobro, $request->validated('motivo'), $request->user('plataforma'));

        return redirect()->route('plataforma.finanzas.cobros.index')->with('exito', 'Cobro anulado. Ya no suma al balance; queda en el historial con su motivo.');
    }
}
