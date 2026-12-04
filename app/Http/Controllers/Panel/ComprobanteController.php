<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RechazarComprobanteRequest;
use App\Models\ComprobanteTransferencia;
use App\Models\Pedido;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pagos\AlmacenComprobantes;
use App\Servicios\Pagos\ServicioPagos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Los comprobantes de transferencia de un pedido: verlos, validarlos o rechazarlos. */
class ComprobanteController extends Controller
{
    public function __construct(private readonly ServicioPagos $pagos) {}

    /**
     * La imagen, desde el disco privado: nunca tiene dirección pública. Sin
     * caché compartida ni guardada, porque trae datos bancarios.
     */
    public function imagen(AlmacenComprobantes $almacen, Pedido $pedido, ComprobanteTransferencia $comprobante, int $ancho): Response
    {
        $this->exigirDelPedido($pedido, $comprobante);
        $contenido = $almacen->archivo($comprobante->public_id, $ancho);
        abort_if($contenido === null, 404);

        return response($contenido, 200, [
            'Content-Type' => 'image/webp',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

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
