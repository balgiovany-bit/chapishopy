<?php

namespace App\Servicios;

/**
 * Aritmética de dinero sobre cadenas DECIMAL(12,2) con bcmath. Nunca float.
 * El redondeo es "mitad hacia arriba" y se aplica una sola vez, al final de
 * cada cálculo, no renglón por renglón.
 */
final class Dinero
{
    private const ESCALA_INTERMEDIA = 6;

    public static function sumar(string ...$montos): string
    {
        return array_reduce($montos, fn (string $total, string $monto) => bcadd($total, $monto, 2), '0.00');
    }

    public static function restar(string $a, string $b): string
    {
        return bcsub($a, $b, 2);
    }

    public static function multiplicar(string $monto, int $cantidad): string
    {
        return bcmul($monto, (string) $cantidad, 2);
    }

    /** Porcentaje de un monto, redondeado a centavos: 3 % de 85.50 = 2.565 → 2.57. */
    public static function porcentaje(string $monto, string $porcentaje): string
    {
        $exacto = bcdiv(bcmul($monto, $porcentaje, self::ESCALA_INTERMEDIA), '100', self::ESCALA_INTERMEDIA);

        return self::redondear($exacto);
    }

    /** Mitad hacia arriba, para montos no negativos. */
    public static function redondear(string $monto): string
    {
        return bcadd($monto, '0.005', 2);
    }

    public static function minimo(string $a, string $b): string
    {
        return bccomp($a, $b, 2) <= 0 ? $a : $b;
    }

    public static function maximo(string $a, string $b): string
    {
        return bccomp($a, $b, 2) >= 0 ? $a : $b;
    }

    /** "Q1,234.50" sin pasar por float (el mismo formato que el componente <x-dinero>). */
    public static function formatear(string $monto, string $moneda = 'Q'): string
    {
        [$entero, $decimales] = array_pad(explode('.', bcadd($monto, '0', 2), 2), 2, '00');
        $negativo = str_starts_with($entero, '-');
        $entero = strrev(implode(',', str_split(strrev(ltrim($entero, '-')), 3)));

        return ($negativo ? '-' : '').$moneda.$entero.'.'.$decimales;
    }

    public static function alcanza(string $monto, string $umbral): bool
    {
        return bccomp($monto, $umbral, 2) >= 0;
    }
}
