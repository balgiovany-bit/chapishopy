<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoResena;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\FiltrarResenasRequest;
use App\Http\Requests\Panel\ResponderResenaRequest;
use App\Models\Resena;
use App\Servicios\Vitrina\ServicioResenas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Moderación de reseñas de la tienda activa: aprobar, rechazar o responder; nunca editar el texto del cliente. */
class ResenaController extends Controller
{
    public function __construct(private readonly ServicioResenas $resenas) {}

    public function index(FiltrarResenasRequest $request): View
    {
        $estado = $request->validated('estado');

        return view('panel.resenas.index', [
            'resenas' => Resena::query()
                ->select(['id', 'tienda_id', 'producto_id', 'cliente_id', 'pedido_id', 'calificacion', 'comentario', 'estado', 'respuesta_comercio', 'created_at'])
                ->with(['producto:id,tienda_id,nombre,slug', 'cliente:id,tienda_id,nombre'])
                ->when($estado, fn ($consulta) => $consulta->where('estado', $estado))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'estado' => $estado,
        ]);
    }

    public function aprobar(Resena $resena): RedirectResponse
    {
        $this->resenas->moderar($resena, EstadoResena::Aprobada);

        return back()->with('exito', 'Reseña publicada.');
    }

    public function rechazar(Resena $resena): RedirectResponse
    {
        $this->resenas->moderar($resena, EstadoResena::Rechazada);

        return back()->with('exito', 'Reseña rechazada: no se mostrará en la vitrina.');
    }

    public function responder(ResponderResenaRequest $request, Resena $resena): RedirectResponse
    {
        $this->resenas->responder($resena, $request->validated('respuesta'));

        return back()->with('exito', 'Respuesta guardada.');
    }
}
