<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\TonoComunicado;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\PublicarComunicadoRequest;
use App\Models\Comunicado;
use App\Servicios\Plataforma\ServicioComunicados;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Comunicados a los comercios. Solo el superadministrador (Gate plataforma.comunicados). */
class ComunicadoController extends Controller
{
    public function __construct(private readonly ServicioComunicados $comunicados) {}

    public function index(): View
    {
        return view('plataforma.comunicados.index', [
            'comunicados' => Comunicado::with('autor:id,nombre')->latest('id')->limit(50)->get(),
            'tonos' => TonoComunicado::cases(),
        ]);
    }

    public function store(PublicarComunicadoRequest $request): RedirectResponse
    {
        $this->comunicados->publicar($request->validated(), $request->user('plataforma'));

        return redirect()->route('plataforma.comunicados.index')->with('exito', 'Comunicado publicado. Lo verán todas las tiendas en su panel mientras esté vigente.');
    }

    public function retirar(Comunicado $comunicado): RedirectResponse
    {
        $this->comunicados->retirar($comunicado);

        return redirect()->route('plataforma.comunicados.index')->with('exito', 'Comunicado retirado.');
    }
}
