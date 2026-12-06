<?php

namespace App\Servicios\Exportacion;

/**
 * Una celda de texto que empieza con =, +, -, @, tabulador o retorno, Excel
 * la toma como fórmula: un comprador que se registra como
 * =HYPERLINK("http://…") tendría un enlace vivo en el archivo de la tienda.
 * Se le antepone un apóstrofo, que Excel muestra como texto. Los números
 * (también los negativos, como una devolución) quedan como están.
 */
final class CeldaCsv
{
    private const PELIGROSOS = ['=', '+', '-', '@', "\t", "\r"];

    public static function segura(string|int|null $valor): string|int
    {
        if ($valor === null) {
            return '';
        }
        if (is_int($valor) || is_numeric($valor) || $valor === '') {
            return $valor;
        }

        return in_array($valor[0], self::PELIGROSOS, true) ? "'".$valor : $valor;
    }
}
