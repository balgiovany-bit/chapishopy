<?php

namespace App\Servicios\Fiscal\Nit;

/**
 * Consulta simulada: solo conoce el directorio ficticio de config/fel.php,
 * para demostrar el autollenado. Cualquier otro NIT válido no tiene nombre
 * conocido y el comprador lo escribe.
 */
class ConsultaNitSimulada implements ConsultaNit
{
    public function nombreDe(string $nit): ?string
    {
        $nombre = config('fel.consulta_nit.directorio_simulado.'.$nit);

        return is_string($nombre) ? $nombre : null;
    }
}
