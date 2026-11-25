<?php

namespace App\Servicios\Fiscal;

use App\Enums\RegimenFiscal;
use Carbon\CarbonInterface;

/**
 * Frases del DTE (catálogo de frases de la SAT) que usa Tienda Universal.
 * FACT lleva la frase de ISR según el régimen de ISR de la tienda; FPEQ, la
 * de "no genera derecho a crédito fiscal".
 */
final class FrasesFel
{
    /** Escenarios de la frase 1 (ISR) que el comercio puede elegir. El 3 exige resolución de la SAT: fuera de alcance. */
    public const ESCENARIOS_ISR = [
        1 => 'Régimen sobre las utilidades: sujeto a pagos trimestrales',
        2 => 'Régimen opcional simplificado: sujeto a retención definitiva',
    ];

    private const TEXTOS = [
        '1.1' => 'Sujeto a pagos trimestrales ISR',
        '1.2' => 'Sujeto a retención definitiva ISR',
        '3.1' => 'No genera derecho a crédito fiscal',
    ];

    /**
     * Frase especial de la NCRE emitida desde el tercer mes calendario siguiente
     * al de la factura (catálogo de frases de la SAT, vigente desde el 10/11/2026).
     */
    public const NOTA_FUERA_DE_PLAZO = ['tipo' => 9, 'escenario' => 22];

    public static function notaFueraDePlazo(CarbonInterface $factura, CarbonInterface $nota): bool
    {
        $mes = fn (CarbonInterface $fecha) => (int) $fecha->copy()->setTimezone('America/Guatemala')->format('Y') * 12
            + (int) $fecha->copy()->setTimezone('America/Guatemala')->format('n');

        return $mes($nota) - $mes($factura) >= 3;
    }

    /** @return list<array{tipo: int, escenario: int}> */
    public static function para(RegimenFiscal $regimen, int $escenarioIsr): array
    {
        return match ($regimen) {
            RegimenFiscal::General => [['tipo' => 1, 'escenario' => $escenarioIsr]],
            RegimenFiscal::PequenoContribuyente => [['tipo' => 3, 'escenario' => 1]],
        };
    }

    public static function texto(int $tipo, int $escenario): ?string
    {
        return self::TEXTOS[$tipo.'.'.$escenario] ?? null;
    }
}
