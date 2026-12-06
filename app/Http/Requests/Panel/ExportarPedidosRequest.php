<?php

namespace App\Http\Requests\Panel;

use App\Multitienda\ContextoTienda;

/** Exportar pedidos con los mismos filtros del listado: dueño y administrador. */
class ExportarPedidosRequest extends FiltrarPedidosRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exportar', app(ContextoTienda::class)->tienda());
    }
}
