<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;

/** Exportar el catálogo con costos y existencias: dueño y administrador. */
class ExportarProductosRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('exportar', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return [];
    }
}
