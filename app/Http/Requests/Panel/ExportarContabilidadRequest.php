<?php

namespace App\Http\Requests\Panel;

use App\Multitienda\ContextoTienda;

/** El resumen para el contador, del periodo elegido en Estadísticas. */
class ExportarContabilidadRequest extends VerEstadisticasRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exportar', app(ContextoTienda::class)->tienda());
    }
}
