<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarCredencialesRequest;
use App\Http\Requests\Panel\GuardarMetodosPagoRequest;
use App\Models\CredencialPasarela;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;
use App\Servicios\Pagos\ServicioCredencialesPasarela;
use App\Servicios\Pagos\ServicioMetodosPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cobros de la tienda activa: credenciales de pasarela (se reemplazan, nunca
 * se muestran) e instrucciones de transferencia y contra entrega. Solo el dueño.
 */
class PagoController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioCredencialesPasarela $credenciales,
        private readonly ServicioMetodosPago $metodos,
        private readonly ProveedoresPasarela $proveedores,
    ) {}

    public function edit(): View
    {
        $this->authorize('update', $this->contexto->tienda());

        return view('panel.pagos.edit', [
            // Solo columnas que se pueden mostrar: ninguna llave sale de la base hacia la vista.
            'credenciales' => CredencialPasarela::get(['id', 'tienda_id', 'proveedor', 'llave_publica', 'llave_secreta_final', 'token_webhook', 'modo', 'verificada_at', 'activa']),
            'proveedores' => $this->proveedores->disponibles(),
            'nombresProveedores' => collect($this->proveedores->disponibles())->mapWithKeys(fn ($p) => [$p => $this->proveedores->etiqueta($p)]),
            'instrucciones' => $this->metodos->instruccionesTransferencia(),
            'contraEntrega' => $this->metodos->aceptaContraEntrega(),
            'disponibles' => $this->metodos->disponibles(),
        ]);
    }

    public function guardarCredenciales(GuardarCredencialesRequest $request): RedirectResponse
    {
        try {
            $this->credenciales->guardar(
                $request->validated('proveedor'),
                $request->validated('llave_publica'),
                $request->validated('llave_secreta'),
                $request->user(),
                $request->validated('secreto_webhook'),
            );
        } catch (ReglaCheckout $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.pagos.edit')->with('exito', 'Credenciales verificadas y guardadas. El pago con tarjeta quedó activo.');
    }

    public function guardarMetodos(GuardarMetodosPagoRequest $request): RedirectResponse
    {
        $this->metodos->guardar($request->validated('transferencia_instrucciones'), (bool) $request->validated('contra_entrega'));

        return redirect()->route('panel.pagos.edit')->with('exito', 'Métodos de pago guardados.');
    }
}
