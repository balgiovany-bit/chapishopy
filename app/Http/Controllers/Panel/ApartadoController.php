<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoApartado;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\DiasApartadoRequest;
use App\Http\Requests\Panel\FiltrarApartadosRequest;
use App\Models\Apartado;
use App\Servicios\Pedidos\ServicioApartados;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Apartados de la tienda activa: entregar en la sucursal, cancelar y días de vigencia. */
class ApartadoController extends Controller
{
    public function __construct(private readonly ServicioApartados $apartados) {}

    public function index(FiltrarApartadosRequest $request): View
    {
        $estado = $request->estado();
        $activos = $estado === EstadoApartado::Activo;

        return view('panel.apartados.index', [
            // Los activos, del que vence primero; los cerrados, del más reciente.
            'apartados' => Apartado::where('estado', $estado)
                ->with(['cliente:id,tienda_id,nombre,email,telefono', 'puntoRetiro:id,tienda_id,nombre'])
                ->orderBy($activos ? 'vence_at' : 'id', $activos ? 'asc' : 'desc')
                ->paginate(25)
                ->withQueryString(),
            'estado' => $estado,
            'dias' => $this->apartados->diasVigencia(),
            'diasMaximos' => ServicioApartados::DIAS_MAXIMOS,
        ]);
    }

    public function entregar(Apartado $apartado): RedirectResponse
    {
        $cambio = $this->apartados->entregar($apartado, request()->user());

        return back()->with($cambio ? 'exito' : 'error', $cambio
            ? "Apartado #{$apartado->numero} entregado."
            : "El apartado #{$apartado->numero} ya estaba cerrado.");
    }

    public function cancelar(Apartado $apartado): RedirectResponse
    {
        $cambio = $this->apartados->cancelar($apartado, request()->user());

        return back()->with($cambio ? 'exito' : 'error', $cambio
            ? "Apartado #{$apartado->numero} cancelado: las unidades volvieron al inventario."
            : "El apartado #{$apartado->numero} ya estaba cerrado.");
    }

    public function dias(DiasApartadoRequest $request): RedirectResponse
    {
        $this->apartados->guardarDias((int) $request->validated('dias'));

        return back()->with('exito', 'Días de vigencia guardados. Aplican a los apartados nuevos.');
    }
}
