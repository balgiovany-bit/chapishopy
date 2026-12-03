<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\CategoriaGasto;
use App\Enums\PeriodicidadGasto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\GastoPlataformaRequest;
use App\Models\GastoPlataforma;
use App\Servicios\Plataforma\Finanzas\ServicioFinanzas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Lo que paga la plataforma. Se retira con borrado lógico; el historial no cambia. */
class GastoPlataformaController extends Controller
{
    public function __construct(private readonly ServicioFinanzas $finanzas) {}

    public function index(): View
    {
        return view('plataforma.finanzas.gastos', [
            'gastos' => GastoPlataforma::orderBy('vigente_hasta')->orderBy('categoria')->orderBy('concepto')->paginate(30),
            'recurrentes' => $this->finanzas->gastosRecurrentes(),
            'categorias' => CategoriaGasto::cases(),
            'periodicidades' => PeriodicidadGasto::cases(),
        ]);
    }

    public function store(GastoPlataformaRequest $request): RedirectResponse
    {
        $this->finanzas->registrarGasto($request->validated(), $request->user('plataforma'));

        return redirect()->route('plataforma.finanzas.gastos.index')->with('exito', 'Gasto registrado.');
    }

    public function edit(GastoPlataforma $gasto): View
    {
        return view('plataforma.finanzas.gasto-editar', [
            'gasto' => $gasto,
            'categorias' => CategoriaGasto::cases(),
            'periodicidades' => PeriodicidadGasto::cases(),
        ]);
    }

    public function update(GastoPlataformaRequest $request, GastoPlataforma $gasto): RedirectResponse
    {
        $this->finanzas->actualizarGasto($gasto, $request->validated());

        return redirect()->route('plataforma.finanzas.gastos.index')->with('exito', 'Gasto actualizado.');
    }

    public function destroy(GastoPlataforma $gasto): RedirectResponse
    {
        $this->finanzas->retirarGasto($gasto);

        return redirect()->route('plataforma.finanzas.gastos.index')->with('exito', 'Gasto retirado. Ya no cuenta en el balance.');
    }
}
