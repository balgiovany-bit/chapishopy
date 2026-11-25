<?php

namespace App\Servicios\Pedidos;

use App\Enums\TipoCupon;
use App\Models\Cupon;
use App\Models\CuponUso;
use App\Models\Pedido;
use App\Servicios\Dinero;
use App\Servicios\Excepciones\ReglaCheckout;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Cupones. La validación que cuenta es la de la transacción del pedido: el
 * cupón se lee con la fila bloqueada, y el uso se registra con un incremento
 * condicional, así que un cupón de un solo uso no lo pueden gastar dos
 * compradores a la vez.
 */
class ServicioCupones
{
    /**
     * Valida el cupón contra el subtotal y el cliente y calcula su efecto.
     * Debe llamarse dentro de la transacción del pedido.
     *
     * @return array{cupon: Cupon, descuento: string, envio_gratis: bool}
     *
     * @throws ReglaCheckout
     */
    public function aplicar(string $codigo, string $subtotal, ?int $clienteId): array
    {
        $cupon = Cupon::where('codigo', mb_strtoupper(trim($codigo)))->lockForUpdate()->first();

        $this->exigirVigente($cupon, $subtotal);

        if ($clienteId !== null && $cupon->limite_por_cliente !== null
            && CuponUso::where('cupon_id', $cupon->id)->where('cliente_id', $clienteId)->count() >= $cupon->limite_por_cliente) {
            throw new ReglaCheckout('Ya usó este cupón el máximo de veces permitido.', 'cupon');
        }

        $descuento = match ($cupon->tipo) {
            TipoCupon::Porcentaje => Dinero::minimo(Dinero::porcentaje($subtotal, $cupon->valor), $subtotal),
            TipoCupon::MontoFijo => Dinero::minimo($cupon->valor, $subtotal),
            TipoCupon::EnvioGratis => '0.00',
        };

        return ['cupon' => $cupon, 'descuento' => $descuento, 'envio_gratis' => $cupon->tipo === TipoCupon::EnvioGratis];
    }

    /** Registra el uso. Cero filas afectadas significa que otro pedido gastó el último uso. */
    public function registrarUso(Cupon $cupon, Pedido $pedido): void
    {
        $afectadas = Cupon::whereKey($cupon->id)
            ->where(fn ($consulta) => $consulta->whereNull('limite_usos')->orWhereColumn('usos', '<', 'limite_usos'))
            ->increment('usos');

        if ($afectadas === 0) {
            throw new ReglaCheckout('El cupón se agotó mientras completaba su compra.', 'cupon');
        }

        $uso = new CuponUso(['cupon_id' => $cupon->id, 'cliente_id' => $pedido->cliente_id, 'pedido_id' => $pedido->id]);
        $uso->save();
    }

    /**
     * Alta o edición de un cupón de la tienda activa. Los usos ya registrados
     * no se tocan.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws ReglaCheckout
     */
    public function guardar(?Cupon $cupon, array $datos): Cupon
    {
        $cupon ??= new Cupon;
        $cupon->fill(collect($datos)->only($cupon->getFillable())->all());

        try {
            $cupon->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCheckout('Ya tiene un cupón con ese código.', 'codigo');
        }

        return $cupon;
    }

    /** @throws ReglaCheckout */
    private function exigirVigente(?Cupon $cupon, string $subtotal): void
    {
        $motivo = match (true) {
            $cupon === null || ! $cupon->activo => 'Ese cupón no existe o ya no está activo.',
            $cupon->inicia_at !== null && $cupon->inicia_at->isFuture() => 'Ese cupón todavía no está vigente.',
            $cupon->termina_at !== null && $cupon->termina_at->isPast() => 'Ese cupón ya venció.',
            $cupon->limite_usos !== null && $cupon->usos >= $cupon->limite_usos => 'Ese cupón ya se agotó.',
            $cupon->monto_minimo !== null && ! Dinero::alcanza($subtotal, $cupon->monto_minimo) => 'Ese cupón aplica a compras desde Q'.$cupon->monto_minimo.'.',
            default => null,
        };

        if ($motivo !== null) {
            throw new ReglaCheckout($motivo, 'cupon');
        }
    }
}
