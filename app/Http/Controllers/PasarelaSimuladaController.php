<?php

namespace App\Http\Controllers;

use App\Jobs\EnviarWebhookSimulado;
use App\Models\Tienda;
use App\Servicios\Pagos\Pasarelas\SimuladorPasarela;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * La página de cobro de la pasarela simulada: lo que en una pasarela real es
 * su sitio, donde el comprador escribe la tarjeta. Aquí no se escribe ninguna:
 * el comprador elige aprobar o rechazar, y la pasarela avisa por webhook.
 * Solo existe si config('pasarela.simulador') está activo.
 */
class PasarelaSimuladaController extends Controller
{
    public function __construct(private readonly SimuladorPasarela $simulador) {}

    public function show(string $referencia): View
    {
        $transaccion = $this->transaccion($referencia);

        return view('pasarela-simulada', [
            'referencia' => $referencia,
            'transaccion' => $transaccion,
            'tienda' => Tienda::find($transaccion['tienda_id']),
        ]);
    }

    public function resolver(Request $request, string $referencia): RedirectResponse
    {
        $transaccion = $this->transaccion($referencia);
        $decision = $request->validate(['decision' => ['required', 'in:aprobar,rechazar']])['decision'];

        if ($transaccion['estado'] === 'pendiente') {
            $estado = $decision === 'aprobar' ? 'aprobado' : 'rechazado';
            $this->simulador->fijarEstado($referencia, $estado);
            EnviarWebhookSimulado::dispatch((int) $transaccion['tienda_id'], $referencia, $estado === 'aprobado' ? 'pago.aprobado' : 'pago.rechazado');
        }

        return redirect()->away($transaccion['retorno'])->with(
            $decision === 'aprobar' ? 'exito' : 'error',
            $decision === 'aprobar' ? 'Pago aprobado. La confirmación llega en unos momentos.' : 'El pago fue rechazado. Puede intentarlo de nuevo.',
        );
    }

    /** @return array{tienda_id: int, pago_id: int, monto: string, moneda: string, estado: string, retorno: string} */
    private function transaccion(string $referencia): array
    {
        abort_unless(config('pasarela.simulador') && preg_match('/^sim_[a-z0-9]{24}$/', $referencia) === 1, 404);

        return $this->simulador->transaccion($referencia) ?? abort(404);
    }
}
