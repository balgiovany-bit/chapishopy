<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\GuardarAvisoExistenciaRequest;
use App\Models\AvisoExistencia;
use App\Models\Cliente;
use App\Servicios\Vitrina\ServicioAvisosExistencia;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * «Avísame cuando haya» del comprador con cuenta (middleware cliente.cuenta).
 * El comprador sale de la sesión, nunca de la petición; el aviso a cancelar
 * lo encuentra el ámbito de tienda y lo autoriza AvisoExistenciaPolicy.
 */
class AvisoExistenciaController extends Controller
{
    public function __construct(
        private readonly ServicioCuentaCliente $cuentas,
        private readonly ServicioAvisosExistencia $avisos,
    ) {}

    public function store(GuardarAvisoExistenciaRequest $request): RedirectResponse
    {
        $this->avisos->pedir($this->cliente(), (int) $request->validated('variante_id'));

        return redirect()->back(302, [], route('vitrina.cuenta.show').'#avisos-existencia')
            ->with('exito', 'Listo: le avisaremos por correo cuando vuelva a haber.');
    }

    public function destroy(AvisoExistencia $aviso): RedirectResponse
    {
        Gate::forUser($this->cliente())->authorize('delete', $aviso);
        $this->avisos->cancelar($aviso);

        return redirect()->to(route('vitrina.cuenta.show').'#avisos-existencia')->with('exito', 'Aviso cancelado.');
    }

    private function cliente(): Cliente
    {
        // cliente.cuenta ya exigió la sesión de esta tienda.
        return $this->cuentas->actual();
    }
}
