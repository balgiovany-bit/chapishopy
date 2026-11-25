<?php

namespace App\Servicios\Fiscal;

use App\Enums\RegimenFiscal;
use App\Servicios\Dinero;
use Carbon\CarbonInterface;
use LogicException;

/**
 * Desglose fiscal de un documento, con bcmath y en centavos.
 *
 * El precio en Guatemala ya incluye el IVA, así que no se suma: se separa.
 * Gravable = total ÷ (1 + tasa) e IVA = total − gravable, redondeados una sola
 * vez al nivel del documento. Después, el descuento y el gravable se reparten
 * entre los renglones en proporción a su importe, y los centavos que sobran
 * del reparto van a los renglones de mayor residuo. Así la suma de los
 * renglones es exactamente el total del documento. Nunca total × 0.12.
 *
 * En pequeño contribuyente (FPEQ) no hay desglose: gravable = total, IVA = 0.
 */
class CalculadoraFiscal
{
    /**
     * @param  list<array{descripcion: string, cantidad: int, precio_unitario: string, bien_o_servicio: string, admite_descuento: bool}>  $renglones
     * @return array{renglones: list<array<string, mixed>>, descuento: string, total: string, gravable: string, iva: string, tasa_iva: ?string}
     */
    public function calcular(RegimenFiscal $regimen, array $renglones, ?string $descuento, CarbonInterface $fecha): array
    {
        $precios = array_map(fn (array $renglon) => $this->aCentavos(Dinero::multiplicar($renglon['precio_unitario'], $renglon['cantidad'])), $renglones);

        if ($descuento === null) {
            // Cada renglón trae su descuento ya fijado (la nota de crédito repite el que tuvo en la factura).
            $descuentos = array_map(fn (array $renglon, string $precio) => $this->minimo($this->aCentavos($renglon['descuento'] ?? '0'), $precio), $renglones, $precios);
            $descuentoCentavos = $this->sumar($descuentos);
        } else {
            // El descuento solo se reparte entre los renglones que lo admiten (productos, no el envío).
            $base = array_map(fn (array $renglon, string $precio) => $renglon['admite_descuento'] ? $precio : '0', $renglones, $precios);
            $descuentoCentavos = $this->minimo($this->aCentavos($descuento), $this->sumar($base));
            $descuentos = $this->repartir($descuentoCentavos, $base);
        }
        $totales = array_map(fn (string $precio, string $parte) => bcsub($precio, $parte, 0), $precios, $descuentos);
        $total = $this->sumar($totales);

        $tasa = null;
        $gravables = $totales;
        $gravable = $total;

        if ($regimen->desglosaIva()) {
            $tasa = $this->tasaIva($fecha);
            $divisor = bcadd('1', bcdiv($tasa, '100', 6), 6);
            $gravable = $this->aCentavos(Dinero::redondear(bcdiv($this->aDinero($total), $divisor, 6)));
            $gravables = $this->repartir($gravable, $totales);
        }

        $resultado = [];
        foreach ($renglones as $i => $renglon) {
            $resultado[] = $renglon + [
                'precio' => $this->aDinero($precios[$i]),
                'descuento' => $this->aDinero($descuentos[$i]),
                'total' => $this->aDinero($totales[$i]),
                'gravable' => $this->aDinero($gravables[$i]),
                'iva' => $this->aDinero(bcsub($totales[$i], $gravables[$i], 0)),
            ];
        }

        return [
            'renglones' => $resultado,
            'descuento' => $this->aDinero($descuentoCentavos),
            'total' => $this->aDinero($total),
            'gravable' => $this->aDinero($gravable),
            'iva' => $this->aDinero(bcsub($total, $gravable, 0)),
            'tasa_iva' => $tasa,
        ];
    }

    /** La tasa vigente a la fecha de emisión, en hora de Guatemala. */
    public function tasaIva(CarbonInterface $fecha): string
    {
        $dia = $fecha->copy()->setTimezone('America/Guatemala')->toDateString();
        $vigente = collect(config('fel.tasas_iva'))
            ->sortBy('desde')
            ->filter(fn (array $tasa) => $tasa['desde'] <= $dia)
            ->last();

        if ($vigente === null) {
            throw new LogicException("No hay tasa de IVA configurada para {$dia}.");
        }

        return (string) $vigente['tasa'];
    }

    /**
     * Reparte $monto centavos en proporción a $pesos con el método del mayor
     * residuo: cada parte recibe su cociente entero y los centavos restantes
     * van, uno por renglón, a los de mayor residuo (a igualdad, el primero).
     *
     * @param  list<string>  $pesos
     * @return list<string>
     */
    private function repartir(string $monto, array $pesos): array
    {
        $suma = $this->sumar($pesos);

        if (bccomp($suma, '0', 0) === 0) {
            return array_fill(0, count($pesos), '0');
        }

        $partes = [];
        $residuos = [];
        foreach ($pesos as $i => $peso) {
            $producto = bcmul($monto, $peso, 0);
            $partes[$i] = bcdiv($producto, $suma, 0);
            $residuos[$i] = bcmod($producto, $suma, 0);
        }

        $faltan = (int) bcsub($monto, $this->sumar($partes), 0);
        $orden = array_keys($residuos);
        usort($orden, fn (int $a, int $b) => bccomp($residuos[$b], $residuos[$a], 0) ?: $a <=> $b);

        foreach (array_slice($orden, 0, $faltan) as $i) {
            $partes[$i] = bcadd($partes[$i], '1', 0);
        }

        return $partes;
    }

    /** @param  list<string>  $centavos */
    private function sumar(array $centavos): string
    {
        return array_reduce($centavos, fn (string $total, string $parte) => bcadd($total, $parte, 0), '0');
    }

    private function minimo(string $a, string $b): string
    {
        return bccomp($a, $b, 0) <= 0 ? $a : $b;
    }

    private function aCentavos(string $monto): string
    {
        return bcmul($monto, '100', 0);
    }

    private function aDinero(string $centavos): string
    {
        return bcdiv($centavos, '100', 2);
    }
}
