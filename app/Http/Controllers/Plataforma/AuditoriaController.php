<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\EventoAuditoria;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\FiltrarListadoRequest;
use App\Models\RegistroAuditoria;
use Illuminate\View\View;

class AuditoriaController extends Controller
{
    public function index(FiltrarListadoRequest $request): View
    {
        $filtros = $request->validated();

        return view('plataforma.auditoria.index', [
            'registros' => RegistroAuditoria::with(['tienda:id,nombre', 'administradorReal:id,nombre'])
                ->when($filtros['evento'] ?? null, fn ($q, $evento) => $q->where('evento', $evento))
                ->when($filtros['tienda'] ?? null, fn ($q, $id) => $q->where('tienda_id', $id))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'eventos' => EventoAuditoria::cases(),
            'filtros' => $filtros,
        ]);
    }
}
