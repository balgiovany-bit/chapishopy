<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoPedido;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\FiltrarClientesRequest;
use App\Models\Cliente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/** Clientes de la tienda activa: quién compró, cuánto y qué. Solo consulta. */
class ClienteController extends Controller
{
    public function index(FiltrarClientesRequest $request): View
    {
        $buscar = $request->validated('buscar');

        return view('panel.clientes.index', [
            // select() va antes de los agregados: después los reemplazaría.
            'clientes' => $this->conTotales(Cliente::query()->select(['id', 'tienda_id', 'nombre', 'email', 'telefono', 'created_at']))
                ->when($buscar, fn ($consulta) => $consulta->where(fn ($q) => $q
                    ->where('nombre', 'like', '%'.$buscar.'%')
                    ->orWhere('email', 'like', '%'.$buscar.'%')))
                ->orderByDesc('total_comprado')
                ->orderBy('nombre')
                ->paginate(25)
                ->withQueryString(),
            'buscar' => $buscar,
        ]);
    }

    public function show(Cliente $cliente): View
    {
        $cliente = $this->conTotales(Cliente::whereKey($cliente->id))->firstOrFail();
        $cliente->load([
            'pedidos' => fn ($consulta) => $consulta->select(['id', 'tienda_id', 'cliente_id', 'numero', 'estado', 'total', 'metodo_entrega', 'created_at'])->latest('id'),
            'direcciones',
        ]);

        return view('panel.clientes.show', ['cliente' => $cliente]);
    }

    /** Pedidos y monto comprado, contando solo los pedidos que se pagaron. */
    private function conTotales(Builder $consulta): Builder
    {
        $pagados = fn ($pedidos) => $pedidos->whereIn('estado', array_filter(EstadoPedido::cases(), fn (EstadoPedido $estado) => $estado->fuePagado()));

        return $consulta
            ->withCount(['pedidos', 'pedidos as pedidos_pagados' => $pagados])
            ->withSum(['pedidos as total_comprado' => $pagados], 'total')
            ->withMax('pedidos as ultimo_pedido_at', 'created_at')
            ->withCasts(['ultimo_pedido_at' => 'datetime']);
    }
}
