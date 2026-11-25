<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RechazarComprobanteRequest;
use App\Models\ComprobanteTransferencia;
use App\Models\Pedido;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pagos\ServicioPagos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Validación manual de los comprobantes de transferencia de un pedido. */
class ComprobanteController extends Controller
{
    public function __construct(private readonly ServicioPagos $pagos) {}

    public function validar(Request $request, Pedido $pedido, ComprobanteTransferencia $comprobante): RedirectResponse
    {
        $this->exigirDelPedido($pedido, $comprobante);

        try {
            $this->pagos->validarComprobante($comprobante, $request->user());
        } catch (ReglaCheckout $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.pedidos.show', $pedido)->with('exito', 'Comprobante validado: el pedido quedó pagado.');
    }

    public function rechazar(RechazarComprobanteRequest $request, Pedido $pedido, ComprobanteTransferencia $comprobante): RedirectResponse
    {
        $this->exigirDelPedido($pedido, $comprobante);

        try {
            $this->pagos->rechazarComprobante($comprobante, $request->user(), $request->validated('motivo'));
        } catch (ReglaCheckout $e) {
            return back()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.pedidos.show', $pedido)->with('exito', 'Comprobante rechazado. El comprador verá el motivo y podrá subir otro.');
    }

    /** /pedidos/A/comprobantes/{de B} no existe, aunque ambos sean de la tienda. */
    private function exigirDelPedido(Pedido $pedido, ComprobanteTransferencia $comprobante): void
    {
        $comprobante->loadMissing('pago:id,tienda_id,pedido_id');

        abort_unless($comprobante->pago?->pedido_id === $pedido->id, 404);
    }
}
