<?php

namespace App\Servicios\Fiscal\Nit;

/**
 * Nombre a nombre de quien está un NIT. La SAT no ofrece una consulta pública:
 * lo da el certificador FEL que contrate el comercio (Infile, Digifact…), con
 * su contrato. Mientras no lo haya, ConsultaNitSimulada. Pasar a producción es
 * agregar la implementación del certificador, como con Certificador.
 *
 * Recibe el NIT ya normalizado y validado. Cualquier excepción se trata como
 * falla pasajera: se registra y el comprador escribe el nombre a mano.
 */
interface ConsultaNit
{
    public function nombreDe(string $nit): ?string;
}
