<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\GuardarFavoritoRequest;
use App\Models\Cliente;
use App\Models\Favorito;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use App\Servicios\Vitrina\ServicioFavoritos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * «Mis favoritos» del comprador con cuenta (middleware cliente.cuenta). El
 * comprador sale de la sesión, nunca de la petición; el favorito a quitar lo
 * encuentra el ámbito de tienda y lo autoriza FavoritoPolicy.
 */
class FavoritoController extends Controller
{
    public function __construct(
        private readonly ServicioCuentaCliente $cuentas,
        private readonly ServicioFavoritos $favoritos,
    ) {}

    public function index(Request $request): View
    {
        return view('vitrina.cuenta.favoritos', [
            'favoritos' => $this->favoritos->listado($this->cliente(), $request->integer('pagina', 1)),
        ]);
    }

    public function store(GuardarFavoritoRequest $request): RedirectResponse
    {
        $this->favoritos->agregar($this->cliente(), (int) $request->validated('producto_id'));

        return redirect()->back(302, [], route('vitrina.cuenta.favoritos'))->with('exito', 'Guardado en sus favoritos.');
    }

    public function destroy(Favorito $favorito): RedirectResponse
    {
        Gate::forUser($this->cliente())->authorize('delete', $favorito);
        $this->favoritos->quitar($favorito);

        return redirect()->back(302, [], route('vitrina.cuenta.favoritos'))->with('exito', 'Quitado de sus favoritos.');
    }

    private function cliente(): Cliente
    {
        // cliente.cuenta ya exigió la sesión de esta tienda.
        return $this->cuentas->actual();
    }
}
