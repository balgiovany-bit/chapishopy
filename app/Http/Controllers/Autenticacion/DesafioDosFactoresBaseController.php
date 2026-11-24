<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\CodigoDosFactoresRequest;
use App\Servicios\Autenticacion\ServicioInicioSesion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Segundo paso del ingreso: el código de la aplicación autenticadora. */
abstract class DesafioDosFactoresBaseController extends Controller
{
    use Area;

    public function __construct(protected readonly ServicioInicioSesion $sesiones) {}

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->sesiones->pendiente($this->guard(), $request) === null) {
            return redirect($this->ruta('ingresar'))->with('aviso', 'Ingrese de nuevo su correo y contraseña.');
        }

        return view('autenticacion.desafio', $this->datosArea());
    }

    public function store(CodigoDosFactoresRequest $request): RedirectResponse
    {
        $this->sesiones->superarDesafio($this->guard(), $request->validated('codigo'), $request);

        return redirect()->intended($this->ruta('inicio'));
    }
}
