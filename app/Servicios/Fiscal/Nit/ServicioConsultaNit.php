<?php

namespace App\Servicios\Fiscal\Nit;

use App\Rules\NitGuatemala;
use Throwable;

/**
 * Comprueba un NIT (o CUI) con su dígito verificador y, si es válido, busca
 * el nombre con el consultor configurado. Es comodidad para el comprador: el
 * checkout vuelve a validar el NIT en el servidor al crear el pedido.
 */
class ServicioConsultaNit
{
    public function __construct(private readonly ConsultaNit $consulta) {}

    /** @return array{valido: bool, nit: ?string, nombre: ?string, mensaje: string} */
    public function consultar(string $entrada): array
    {
        $nit = NitGuatemala::normalizar($entrada);

        if ($nit === null || $nit === 'CF') {
            return ['valido' => true, 'nit' => 'CF', 'nombre' => 'Consumidor final', 'mensaje' => 'Factura a consumidor final.'];
        }

        $valido = preg_match('/^\d{13}$/', $nit) === 1 ? NitGuatemala::esCuiValido($nit) : NitGuatemala::esNitValido($nit);

        if (! $valido) {
            return [
                'valido' => false,
                'nit' => $nit,
                'nombre' => null,
                'mensaje' => 'Revise el NIT: el dígito verificador no corresponde. Si no necesita factura a su nombre, escriba CF.',
            ];
        }

        try {
            $nombre = $this->consulta->nombreDe($nit);
        } catch (Throwable $error) {
            report($error);
            $nombre = null;
        }

        return [
            'valido' => true,
            'nit' => $nit,
            'nombre' => $nombre,
            'mensaje' => $nombre === null
                ? 'NIT válido. Escriba el nombre como aparece en su RTU.'
                : 'NIT válido. Revise que el nombre sea el correcto.',
        ];
    }
}
