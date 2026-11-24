<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\IniciarSesionRequest;
use App\Servicios\Autenticacion\ServicioInicioSesion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class SesionBaseController extends Controller
{
    use Area;

    public function __construct(protected readonly ServicioInicioSesion $sesiones) {}

    public function create(): View
    {
        return view('autenticacion.ingresar', $this->datosArea());
    }

    public function store(IniciarSesionRequest $request): RedirectResponse
    {
        $requiereDesafio = $this->sesiones->intentar(
            $this->guard(),
            $request->validated('email'),
            $request->validated('password'),
            $request,
        );

        if ($requiereDesafio) {
            return redirect($this->ruta('desafio'));
        }

        return redirect()->intended($this->ruta('inicio'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->sesiones->cerrarSesion($this->guard(), $request);

        return redirect($this->ruta('ingresar'))->with('exito', 'Cerró su sesión.');
    }
}
