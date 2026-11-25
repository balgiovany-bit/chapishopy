<?php

namespace App\Servicios\Pagos\Pasarelas;

use App\Models\CredencialPasarela;
use App\Models\Pago;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Pasarela simulada: una implementación más de PasarelaPagos, no un atajo.
 * Tiene su propia "API" (el estado de cada transacción, guardado aparte del
 * pedido) y firma sus webhooks con HMAC SHA-256 sobre "marca.cuerpo", así que
 * ejercita exactamente la misma verificación de firma, idempotencia y
 * confirmación que una pasarela real.
 *
 * Cabecera de firma: X-Firma: t={marca},v1={hmac}.
 */
class SimuladorPasarela implements PasarelaPagos
{
    public const PROVEEDOR = 'simulador';

    private const DIAS_TRANSACCION = 7;

    public function verificarCredenciales(?string $llavePublica, string $llaveSecreta): bool
    {
        return str_starts_with($llaveSecreta, 'sk_sim_') && strlen($llaveSecreta) >= 16
            && ($llavePublica === null || $llavePublica === '' || str_starts_with($llavePublica, 'pk_sim_'));
    }

    public function iniciarCobro(CredencialPasarela $credencial, Pago $pago, string $urlRetorno): array
    {
        $referencia = 'sim_'.Str::lower(Str::random(24));

        Cache::put($this->llave($referencia), [
            'tienda_id' => $pago->tienda_id,
            'pago_id' => $pago->id,
            'monto' => $pago->monto,
            'moneda' => $pago->moneda,
            'estado' => 'pendiente',
            'retorno' => $urlRetorno,
        ], now()->addDays(self::DIAS_TRANSACCION));

        return ['referencia' => $referencia, 'url' => route('pasarela-simulada.show', ['referencia' => $referencia])];
    }

    public function consultar(CredencialPasarela $credencial, string $referencia): array
    {
        $transaccion = $this->transaccion($referencia);

        // Una pasarela solo responde por las transacciones de la cuenta que pregunta.
        if ($transaccion === null || (int) $transaccion['tienda_id'] !== (int) $credencial->tienda_id) {
            return ['estado' => 'desconocido', 'monto' => null, 'moneda' => null];
        }

        return ['estado' => $transaccion['estado'], 'monto' => $transaccion['monto'], 'moneda' => $transaccion['moneda']];
    }

    public function verificarFirma(string $cuerpo, ?string $cabeceraFirma, string $secreto): ?int
    {
        if ($cabeceraFirma === null || preg_match('/^t=(\d{1,12}),v1=([a-f0-9]{64})$/', $cabeceraFirma, $partes) !== 1) {
            return null;
        }

        $esperada = hash_hmac('sha256', $partes[1].'.'.$cuerpo, $secreto);

        // Comparación en tiempo constante.
        return hash_equals($esperada, $partes[2]) ? (int) $partes[1] : null;
    }

    /** Firma un cuerpo como lo hace la pasarela al enviar su webhook. */
    public function firmar(string $cuerpo, string $secreto, ?int $marca = null): string
    {
        $marca ??= now()->getTimestamp();

        return 't='.$marca.',v1='.hash_hmac('sha256', $marca.'.'.$cuerpo, $secreto);
    }

    /** @return array{tienda_id: int, pago_id: int, monto: string, moneda: string, estado: string, retorno: string}|null */
    public function transaccion(string $referencia): ?array
    {
        $transaccion = Cache::get($this->llave($referencia));

        return is_array($transaccion) ? $transaccion : null;
    }

    /** Lo que el comprador decide en la página de la pasarela (o lo que una prueba fija). */
    public function fijarEstado(string $referencia, string $estado, ?string $monto = null, ?string $moneda = null): void
    {
        $transaccion = $this->transaccion($referencia) ?? ['tienda_id' => 0, 'pago_id' => 0, 'monto' => '0.00', 'moneda' => 'GTQ', 'estado' => 'pendiente', 'retorno' => '/'];

        Cache::put($this->llave($referencia), array_merge($transaccion, array_filter([
            'estado' => $estado,
            'monto' => $monto,
            'moneda' => $moneda,
        ], fn ($valor) => $valor !== null)), now()->addDays(self::DIAS_TRANSACCION));
    }

    private function llave(string $referencia): string
    {
        return 'pasarela-simulada:'.$referencia;
    }
}
