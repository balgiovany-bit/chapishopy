<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\FiltrarClientesRequest;
use App\Models\Cliente;
use Illuminate\View\View;

/** Clientes de la tienda activa: quién compró, cuánto y qué. Solo consulta. */
class ClienteController extends Controller
{
    public function index(FiltrarClientesRequest $request): View
    {
        $buscar = $request->validated('buscar');
        $promociones = (bool) $request->validated('promociones');

        return view('panel.clientes.index', [
            // select() va antes de los agregados: después los reemplazaría.
            'clientes' => Cliente::query()->select(['id', 'tienda_id', 'nombre', 'email', 'telefono', 'acepta_marketing', 'email_verified_at', 'created_at'])
                ->conTotales()
                ->filtrados($buscar, $promociones)
                ->orderByDesc('total_comprado')
                ->orderBy('nombre')
                ->paginate(25)
                ->withQueryString(),
            'buscar' => $buscar,
            'promociones' => $promociones,
            'conPromociones' => Cliente::aceptanPromociones()->count(),
        ]);
    }

    public function show(Cliente $cliente): View
    {
        $cliente = Cliente::whereKey($cliente->id)->conTotales()->firstOrFail();
        $cliente->load([
            'pedidos' => fn ($consulta) => $consulta->select(['id', 'tienda_id', 'cliente_id', 'numero', 'estado', 'total', 'metodo_entrega', 'created_at'])->latest('id'),
            'direcciones',
        ]);

        return view('panel.clientes.show', ['cliente' => $cliente]);
    }
}
