<?php

namespace App\Http\Controllers\Panel;

use App\Enums\MetodoReembolso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\FiltrarDevolucionesRequest;
use App\Http\Requests\Panel\RegistrarDevolucionRequest;
use App\Http\Requests\Panel\RegistrarReembolsoRequest;
use App\Models\Devolucion;
use App\Models\Pedido;
use App\Servicios\Devoluciones\ServicioDevoluciones;
use App\Servicios\Excepciones\ReglaDevolucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Devoluciones de la tienda activa: listado, registro sobre un pedido, aprobación, rechazo y reembolso. */
class DevolucionController extends Controller
{
    public function __construct(private readonly ServicioDevoluciones $devoluciones) {}

    public function index(FiltrarDevolucionesRequest $request): View
    {
        $estado = $request->validated('estado');

        return view('panel.devoluciones.index', [
            'devoluciones' => Devolucion::query()
                ->select(['id', 'tienda_id', 'pedido_id', 'numero', 'motivo', 'estado', 'monto_envio', 'monto_reembolsado', 'created_at'])
                ->with(['pedido:id,tienda_id,numero', 'items:id,tienda_id,devolucion_id,cantidad,monto'])
                ->when($estado, fn ($consulta) => $consulta->where('estado', $estado))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'estado' => $estado,
        ]);
    }

    public function store(RegistrarDevolucionRequest $request, Pedido $pedido): RedirectResponse
    {
        try {
            $devolucion = $this->devoluciones->registrar($pedido, $request->renglones(), $request->validated('motivo'), $request->boolean('devolver_envio'), $request->user());
        } catch (ReglaDevolucion $e) {
            return back()->withErrors([$e->campo => $e->getMessage()])->withInput();
        }

        return redirect()->route('panel.pedidos.show', $pedido)->with('exito', "Devolución #{$devolucion->numero} registrada. Revísela y apruébela cuando reciba la mercadería.");
    }

    public function aprobar(Request $request, Devolucion $devolucion): RedirectResponse
    {
        try {
            $this->devoluciones->aprobar($devolucion, $request->user());
        } catch (ReglaDevolucion $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return back()->with('exito', 'Devolución aprobada: el inventario se actualizó y la nota de crédito se está emitiendo.');
    }

    public function rechazar(Request $request, Devolucion $devolucion): RedirectResponse
    {
        try {
            $this->devoluciones->rechazar($devolucion, $request->user());
        } catch (ReglaDevolucion $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return back()->with('exito', 'Devolución rechazada.');
    }

    public function reembolso(RegistrarReembolsoRequest $request, Devolucion $devolucion): RedirectResponse
    {
        try {
            $this->devoluciones->registrarReembolso($devolucion, MetodoReembolso::from($request->validated('metodo_reembolso')), $request->monto(), $request->user());
        } catch (ReglaDevolucion $e) {
            return back()->withErrors([$e->campo => $e->getMessage()])->withInput();
        }

        return back()->with('exito', 'Reembolso registrado.');
    }
}
