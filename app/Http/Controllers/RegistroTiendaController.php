<?php

namespace App\Http\Controllers;

use App\Enums\RubroTienda;
use App\Http\Requests\RegistrarTiendaRequest;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Registro público de un comercio nuevo. */
class RegistroTiendaController extends Controller
{
    public function __construct(private readonly ServicioTiendas $tiendas) {}

    public function create(): View
    {
        return view('registro', ['rubros' => RubroTienda::cases()]);
    }

    public function store(RegistrarTiendaRequest $request): RedirectResponse
    {
        [, $dueno] = $this->tiendas->registrar($request->safe()->only([
            'nombre_tienda', 'slug', 'nombre_dueno', 'email_dueno', 'telefono', 'rubro', 'password',
        ]));

        Auth::guard('web')->login($dueno);
        $request->session()->regenerate();

        // El middleware lo lleva a activar el doble factor, obligatorio para el dueño.
        return redirect()->route('panel.inicio')->with('exito', '¡Su tienda está creada!');
    }
}
