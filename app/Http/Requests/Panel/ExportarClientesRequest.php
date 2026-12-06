<?php

namespace App\Http\Requests\Panel;

use App\Multitienda\ContextoTienda;

/** Exportar clientes con los mismos filtros del listado: dueño y administrador. */
class ExportarClientesRequest extends FiltrarClientesRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exportar', app(ContextoTienda::class)->tienda());
    }
}
