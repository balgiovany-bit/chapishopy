<?php

namespace App\Servicios\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EventoAuditoria;
use App\Models\CredencialPasarela;
use App\Models\Pago;
use App\Models\Tienda;
use App\Models\WebhookEvento;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Pagos\Pasarelas\PasarelaPagos;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Procesa el aviso de una pasarela con los siete controles de CLAUDE.md §6,
 * en este orden:
 *
 * 1. El token de la URL identifica la tienda. Identifica, no autentica.
 * 2. Firma HMAC SHA-256 verificada con el secreto de ESA tienda.
 * 3. Ventana de tiempo de la firma: un mensaje capturado no se reutiliza.
 * 4. Evento único: entregado dos veces, se procesa una.
 * 5. El pago referido debe ser de la tienda del token.
 * 6. Confirmación contra la API de la pasarela antes de aprobar.
 * 7. Monto y moneda contra el total del pedido.
 *
 * El token lleva el id de la tienda como prefijo ("7.xK3…"): con él se fija el
 * contexto y la credencial se busca con el ámbito normal, sin desactivarlo.
 *
 * @phpstan-type Resultado array{0: int, 1: array<string, string>}
 */
class ProcesadorWebhook
{
    public function __construct(
        private readonly ProveedoresPasarela $proveedores,
        private readonly ServicioPagos $pagos,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    /** @return array{0: int, 1: array<string, string>} código HTTP y cuerpo de la respuesta */
    public function procesar(string $proveedor, string $token, string $cuerpo, ?string $firma): array
    {
        // 1. El token identifica la tienda y su credencial.
        $pasarela = $this->proveedores->para($proveedor);
        $tienda = preg_match('/^(\d{1,10})\.[A-Za-z0-9]{40,}$/', $token, $partes) === 1 ? Tienda::find((int) $partes[1]) : null;

        if ($pasarela === null || $tienda === null) {
            return $this->noEncontrado();
        }

        return app(ContextoTienda::class)->ejecutarEn($tienda, function () use ($pasarela, $proveedor, $token, $cuerpo, $firma) {
            $credencial = CredencialPasarela::where('proveedor', $proveedor)->where('token_webhook', $token)->where('activa', true)->first();

            if ($credencial === null) {
                return $this->noEncontrado();
            }

            $evento = json_decode($cuerpo, true);
            $evento = is_array($evento) ? $evento : null;

            // 2 y 3. Firma con el secreto de esta tienda, dentro de la ventana de tiempo.
            $marca = $pasarela->verificarFirma($cuerpo, $firma, $credencial->secreto_webhook);
            $ventana = (int) config('pasarela.ventana_segundos');

            if ($marca === null || abs(now()->getTimestamp() - $marca) > $ventana) {
                $motivo = $marca === null ? 'Firma inválida.' : 'Firma fuera de la ventana de tiempo.';
                // Sin firma válida no se registra el id del evento: no puede "gastar" el del aviso real.
                $this->registrarEvento($proveedor, null, $evento, false, $motivo);
                $this->auditoria->registrar(EventoAuditoria::WebhookRechazado, datos: ['proveedor' => $proveedor, 'motivo' => $motivo]);

                return [Response::HTTP_UNAUTHORIZED, ['resultado' => 'rechazado', 'motivo' => $motivo]];
            }

            $id = $evento['id'] ?? null;
            $transaccion = $evento['datos']['transaccion'] ?? null;

            if (! is_string($id) || $id === '' || ! is_string($transaccion) || ! is_string($evento['tipo'] ?? null)) {
                $this->registrarEvento($proveedor, null, $evento, true, 'Evento incompleto.');

                return [Response::HTTP_UNPROCESSABLE_ENTITY, ['resultado' => 'rechazado', 'motivo' => 'Evento incompleto.']];
            }

            return $this->procesarEventoFirmado($pasarela, $credencial, $proveedor, $id, $evento, $transaccion);
        });
    }

    /** @return array{0: int, 1: array<string, string>} */
    private function procesarEventoFirmado(PasarelaPagos $pasarela, CredencialPasarela $credencial, string $proveedor, string $id, array $evento, string $transaccion): array
    {
        // 4. Evento único. El id se fija solo cuando el evento se procesó, en la misma
        // transacción: un aviso que hoy no se puede aplicar (la API aún no confirma)
        // no "gasta" su id, y el reintento de la pasarela sí se procesa. Dos entregas
        // simultáneas chocan en el índice único y una se revierte entera.
        if (WebhookEvento::where('proveedor', $proveedor)->where('evento_externo_id', $id)->exists()) {
            return [Response::HTTP_OK, ['resultado' => 'duplicado']];
        }

        $registro = $this->registrarEvento($proveedor, null, $evento, true, null);

        try {
            $error = DB::transaction(function () use ($pasarela, $credencial, $evento, $transaccion, $registro, $id) {
                $error = $this->aplicar($pasarela, $credencial, $evento, $transaccion);

                if ($error === null || str_starts_with($error, 'Pago aprobado sobre')) {
                    $registro->forceFill(['evento_externo_id' => $id])->save();
                }

                return $error;
            });
        } catch (UniqueConstraintViolationException) {
            $registro->forceFill(['procesado_at' => now(), 'error' => 'Evento duplicado: ya se había procesado.'])->save();

            return [Response::HTTP_OK, ['resultado' => 'duplicado']];
        }

        $registro->forceFill(['procesado_at' => now(), 'error' => $error])->save();

        if ($error !== null && ! str_starts_with($error, 'Pago aprobado sobre')) {
            return [Response::HTTP_UNPROCESSABLE_ENTITY, ['resultado' => 'rechazado', 'motivo' => $error]];
        }

        return [Response::HTTP_OK, ['resultado' => 'procesado']];
    }

    /** Controles 5 a 7 y el efecto del evento. Devuelve el error, o null si se aplicó. */
    private function aplicar(PasarelaPagos $pasarela, CredencialPasarela $credencial, array $evento, string $transaccion): ?string
    {
        return (function () use ($pasarela, $credencial, $evento, $transaccion) {
            // 5. El pago debe ser de la tienda del token (el ámbito lo limita a ella).
            $pago = Pago::with('pedido')->where('referencia_externa', $transaccion)->lockForUpdate()->first();

            if ($pago === null) {
                return 'El pago no pertenece a esta tienda.';
            }

            if ($pago->estado === EstadoPago::Aprobado) {
                return null;
            }

            // 6. La API confirma; el webhook solo avisa.
            $confirmacion = $pasarela->consultar($credencial, $transaccion);

            if ($evento['tipo'] === 'pago.rechazado') {
                if ($confirmacion['estado'] === 'rechazado') {
                    $pago->forceFill(['estado' => EstadoPago::Rechazado, 'payload' => $this->depurar($evento)])->save();
                }

                return null;
            }

            if ($confirmacion['estado'] !== 'aprobado') {
                return 'La pasarela no confirma el pago.';
            }

            // 7. Monto y moneda contra el pedido, no contra lo que dice el aviso.
            if ($confirmacion['moneda'] !== $pago->moneda || $confirmacion['monto'] === null
                || bccomp((string) $confirmacion['monto'], $pago->pedido->total, 2) !== 0) {
                return 'El monto o la moneda no coinciden con el pedido.';
            }

            $pedidoPagado = $this->pagos->aprobar($pago, null, 'Pago confirmado por la pasarela.', $this->depurar($evento));
            $this->auditoria->registrar(EventoAuditoria::PagoConfirmado, $pago, ['pedido' => $pago->pedido->numero, 'monto' => $pago->monto]);

            return $pedidoPagado ? null : 'Pago aprobado sobre un pedido que ya no estaba pendiente: requiere revisión de la tienda.';
        })();
    }

    private function registrarEvento(string $proveedor, ?string $id, ?array $evento, bool $firmaValida, ?string $error): WebhookEvento
    {
        $registro = new WebhookEvento([
            'proveedor' => $proveedor,
            'evento_externo_id' => $id,
            'tipo' => is_string($evento['tipo'] ?? null) ? mb_substr($evento['tipo'], 0, 60) : null,
            'payload' => $evento === null ? null : $this->depurar($evento),
            'firma_valida' => $firmaValida,
            'error' => $error,
        ]);
        $registro->save();

        return $registro;
    }

    /**
     * Lo que se guarda del aviso: solo el evento, sin cabeceras (la firma va
     * en ellas) y sin ninguna llave que parezca un secreto o dato de tarjeta.
     */
    private function depurar(array $evento): array
    {
        $limpio = [];

        foreach ($evento as $llave => $valor) {
            if (preg_match('/firma|signature|secret|secreto|token|llave|key|tarjeta|card|cvv|cvc|pan/i', (string) $llave) === 1) {
                continue;
            }

            $limpio[$llave] = is_array($valor) ? $this->depurar($valor) : $valor;
        }

        return $limpio;
    }

    /** @return array{0: int, 1: array<string, string>} */
    private function noEncontrado(): array
    {
        return [Response::HTTP_NOT_FOUND, ['resultado' => 'desconocido']];
    }
}
