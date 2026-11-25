<?php

namespace Tests\Unit\Fiscal;

use App\Enums\RegimenFiscal;
use App\Servicios\Fiscal\CalculadoraFiscal;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * El desglose del documento fiscal. En Guatemala el precio ya incluye el IVA:
 * gravable = total ÷ 1.12 e IVA = total − gravable, redondeado una sola vez
 * al nivel del documento y repartido después entre los renglones, de modo que
 * la suma de los renglones es exactamente el total. Nunca total × 0.12.
 */
class CalculadoraFiscalTest extends TestCase
{
    private function calcular(RegimenFiscal $regimen, array $renglones, string $descuento = '0.00', ?Carbon $fecha = null): array
    {
        return app(CalculadoraFiscal::class)->calcular($regimen, $renglones, $descuento, $fecha ?? now());
    }

    private function renglon(string $precio, int $cantidad = 1, string $tipo = 'B', bool $conDescuento = true): array
    {
        return ['descripcion' => 'Producto', 'cantidad' => $cantidad, 'precio_unitario' => $precio, 'bien_o_servicio' => $tipo, 'admite_descuento' => $conDescuento];
    }

    private function sumar(array $renglones, string $campo): string
    {
        return array_reduce($renglones, fn (string $total, array $renglon) => bcadd($total, $renglon[$campo], 2), '0.00');
    }

    public function test_fact_desglosa_el_iva_hacia_adentro(): void
    {
        $calculo = $this->calcular(RegimenFiscal::General, [$this->renglon('112.00')]);

        $this->assertSame('112.00', $calculo['total']);
        $this->assertSame('100.00', $calculo['gravable']);
        $this->assertSame('12.00', $calculo['iva'], 'Q112 lleva Q12 de IVA, no Q13.44 (que sería total × 0.12).');
    }

    public function test_un_total_que_no_divide_exacto_se_redondea_una_vez_y_se_reparte(): void
    {
        $calculo = $this->calcular(RegimenFiscal::General, [
            $this->renglon('85.00', 2),
            $this->renglon('35.00', 1, 'S', false),
        ]);

        $this->assertSame('205.00', $calculo['total']);
        $this->assertSame('183.04', $calculo['gravable']);
        $this->assertSame('21.96', $calculo['iva']);
        [$producto, $envio] = $calculo['renglones'];
        $this->assertSame(['170.00', '151.79', '18.21'], [$producto['total'], $producto['gravable'], $producto['iva']]);
        $this->assertSame(['35.00', '31.25', '3.75'], [$envio['total'], $envio['gravable'], $envio['iva']]);
    }

    public function test_la_suma_de_los_renglones_da_exactamente_el_documento(): void
    {
        // Renglón por renglón: 1.00 ÷ 1.12 = 0.89 tres veces = 2.67. El documento dice 2.68.
        $calculo = $this->calcular(RegimenFiscal::General, [$this->renglon('1.00'), $this->renglon('1.00'), $this->renglon('1.00')]);

        $this->assertSame('2.68', $calculo['gravable']);
        $this->assertSame('0.32', $calculo['iva']);
        $this->assertSame('2.68', $this->sumar($calculo['renglones'], 'gravable'));
        $this->assertSame('0.32', $this->sumar($calculo['renglones'], 'iva'));
        foreach ($calculo['renglones'] as $renglon) {
            $this->assertSame($renglon['total'], bcadd($renglon['gravable'], $renglon['iva'], 2));
        }
    }

    public function test_el_descuento_se_reparte_entre_los_productos_y_no_toca_el_envio(): void
    {
        $calculo = $this->calcular(RegimenFiscal::General, [
            $this->renglon('10.00'), $this->renglon('10.00'), $this->renglon('10.00'),
            $this->renglon('25.00', 1, 'S', false),
        ], '1.00');

        $this->assertSame(['0.34', '0.33', '0.33', '0.00'], array_column($calculo['renglones'], 'descuento'));
        $this->assertSame(['9.66', '9.67', '9.67', '25.00'], array_column($calculo['renglones'], 'total'));
        $this->assertSame('54.00', $calculo['total']);
        $this->assertSame('1.00', $calculo['descuento']);
        $this->assertSame('54.00', $this->sumar($calculo['renglones'], 'total'));
    }

    public function test_la_nota_de_credito_respeta_el_descuento_fijo_de_cada_renglon(): void
    {
        // Sin descuento de documento (null): cada renglón trae el suyo, el que le tocó en la factura.
        $calculo = app(CalculadoraFiscal::class)->calcular(RegimenFiscal::General, [
            $this->renglon('10.00') + ['descuento' => '0.33'],
            $this->renglon('35.00', 1, 'S', false) + ['descuento' => '0.00'],
        ], null, now());

        $this->assertSame(['0.33', '0.00'], array_column($calculo['renglones'], 'descuento'));
        $this->assertSame(['9.67', '35.00'], array_column($calculo['renglones'], 'total'));
        $this->assertSame('44.67', $calculo['total']);
        $this->assertSame('0.33', $calculo['descuento']);
        $this->assertSame('44.67', $this->sumar($calculo['renglones'], 'total'));
    }

    public function test_fpeq_no_desglosa_impuesto(): void
    {
        $calculo = $this->calcular(RegimenFiscal::PequenoContribuyente, [
            $this->renglon('85.00', 2),
            $this->renglon('35.00', 1, 'S', false),
        ]);

        $this->assertSame('205.00', $calculo['total']);
        $this->assertSame('205.00', $calculo['gravable']);
        $this->assertSame('0.00', $calculo['iva']);
        $this->assertSame(['0.00', '0.00'], array_column($calculo['renglones'], 'iva'));
    }

    public function test_un_total_en_cero_no_divide_entre_cero(): void
    {
        $calculo = $this->calcular(RegimenFiscal::General, [$this->renglon('50.00')], '50.00');

        $this->assertSame(['0.00', '0.00', '0.00'], [$calculo['total'], $calculo['gravable'], $calculo['iva']]);
    }

    public function test_la_tasa_sale_de_la_configuracion_segun_la_fecha(): void
    {
        config(['fel.tasas_iva' => [
            ['desde' => '1992-01-01', 'tasa' => '12'],
            ['desde' => '2030-01-01', 'tasa' => '15'],
        ]]);

        $hoy = $this->calcular(RegimenFiscal::General, [$this->renglon('115.00')], fecha: Carbon::parse('2026-11-25'));
        $despues = $this->calcular(RegimenFiscal::General, [$this->renglon('115.00')], fecha: Carbon::parse('2030-02-01'));

        $this->assertSame('12', $hoy['tasa_iva']);
        $this->assertSame('102.68', $hoy['gravable']);
        $this->assertSame('15', $despues['tasa_iva']);
        $this->assertSame('100.00', $despues['gravable']);
    }
}
