<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * NIT de Guatemala validado con su dígito verificador (módulo 11), o CUI de
 * 13 dígitos (que la SAT acepta como NIT) con su verificador y un
 * departamento y municipio que existen. Opcionalmente, "CF".
 *
 * La SAT no ofrece una consulta pública de NIT: verificar que el NIT existe y
 * a nombre de quién está solo se puede a través del certificador FEL (fase 6).
 * El verificador sí detecta casi cualquier error al escribirlo.
 */
class NitGuatemala implements ValidationRule
{
    /** Municipios por departamento según RENAP (01 Guatemala … 22 Jutiapa). */
    private const MUNICIPIOS_POR_DEPARTAMENTO = [17, 8, 16, 16, 13, 14, 19, 8, 24, 21, 9, 30, 32, 21, 8, 17, 14, 5, 11, 11, 7, 17];

    public function __construct(private readonly bool $permitirConsumidorFinal = false) {}

    /** "576937-k" → "576937K"; "c/f", "C.F." → "CF". Sin borrar nada que tenga significado. */
    public static function normalizar(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $limpio = strtoupper(preg_replace('/[\s\-.\/]/', '', $valor) ?? '');

        return $limpio === '' ? null : $limpio;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valor = is_string($value) ? $value : '';

        $valido = match (true) {
            $valor === 'CF' => $this->permitirConsumidorFinal,
            preg_match('/^\d{13}$/', $valor) === 1 => self::esCuiValido($valor),
            default => self::esNitValido($valor),
        };

        if (! $valido) {
            $fail($this->permitirConsumidorFinal
                ? 'Revise :attribute: el dígito verificador no corresponde. Si no necesita factura a su nombre, escriba CF.'
                : 'Revise :attribute: el dígito verificador no corresponde.');
        }
    }

    public static function esNitValido(string $nit): bool
    {
        if (preg_match('/^(\d{4,12})([\dK])$/', $nit, $partes) !== 1) {
            return false;
        }

        return $partes[2] === self::verificadorDe($partes[1]);
    }

    /** Pesos 2, 3, 4… de derecha a izquierda; verificador = (11 − suma mod 11) mod 11, y 10 es K. */
    public static function verificadorDe(string $base): string
    {
        $suma = 0;
        foreach (str_split(strrev($base)) as $posicion => $digito) {
            $suma += (int) $digito * ($posicion + 2);
        }

        $verificador = (11 - ($suma % 11)) % 11;

        return $verificador === 10 ? 'K' : (string) $verificador;
    }

    /** 8 dígitos, verificador (pesos 2 a 9, módulo 11), departamento y municipio. */
    public static function esCuiValido(string $cui): bool
    {
        if (preg_match('/^\d{13}$/', $cui) !== 1) {
            return false;
        }

        $suma = 0;
        foreach (str_split(substr($cui, 0, 8)) as $posicion => $digito) {
            $suma += (int) $digito * ($posicion + 2);
        }

        $departamento = (int) substr($cui, 9, 2);
        $municipio = (int) substr($cui, 11, 2);

        return $suma % 11 === (int) $cui[8]
            && $departamento >= 1 && $departamento <= count(self::MUNICIPIOS_POR_DEPARTAMENTO)
            && $municipio >= 1 && $municipio <= self::MUNICIPIOS_POR_DEPARTAMENTO[$departamento - 1];
    }
}
