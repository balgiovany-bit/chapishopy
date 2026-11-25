<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoPedido;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\CambiarEstadoPedidoRequest;
use App\Http\Requests\Panel\FiltrarPedidosRequest;
use App\Models\Pedido;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pedidos\ServicioEstadosPedido;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Pedidos de la tienda activa: listado, detalle y cambio de estado validado. */
class PedidoController extends Controller
{
    public function __construct(private readonly ServicioEstadosPedido $estados) {}

    public function index(FiltrarPedidosRequest $request): View
    {
        $filtros = $request->validated();
        $buscar = $filtros['buscar'] ?? null;

        return view('panel.pedidos.index', [
            'pedidos' => Pedido::query()
                ->select(['id', 'tienda_id', 'cliente_id', 'numero', 'estado', 'total', 'metodo_entrega', 'created_at'])
                ->with('cliente:id,tienda_id,nombre,email')
                ->withCount('items')
                ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
                ->when($buscar, fn ($q) => ctype_digit(ltrim((string) $buscar, '#'))
                    ? $q->where('numero', (int) ltrim((string) $buscar, '#'))
                    : $q->whereHas('cliente', fn ($cliente) => $cliente->where('nombre', 'like', '%'.$buscar.'%')->orWhere('email', 'like', '%'.$buscar.'%')))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'estados' => EstadoPedido::cases(),
            'filtros' => $filtros,
            'pendientes' => Pedido::where('estado', EstadoPedido::Pendiente)->count(),
        ]);
    }

    public function show(Pedido $pedido): View
    {
        $pedido->load([
            'cliente:id,tienda_id,nombre,email,telefono',
            'items.variante:id,tienda_id,producto_id',
            'estados.usuario:id,name',
            'cupon:id,tienda_id,codigo',
            'puntoRetiro',
            'departamento:id,nombre',
            'municipio:id,nombre',
        ]);

        return view('panel.pedidos.show', ['pedido' => $pedido]);
    }

    public function cambiarEstado(CambiarEstadoPedidoRequest $request, Pedido $pedido): RedirectResponse
    {
        try {
            $this->estados->cambiar(
                $pedido,
                EstadoPedido::from($request->validated('estado')),
                $request->user(),
                $request->validated('nota'),
                $request->validated('courier'),
                $request->validated('guia_envio'),
            );
        } catch (ReglaCheckout $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.pedidos.show', $pedido)->with('exito', 'Estado del pedido actualizado.');
    }
}
