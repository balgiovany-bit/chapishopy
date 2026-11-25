<?php

namespace App\Servicios\Fiscal\Certificacion;

use App\Models\DocumentoFiscal;
use Carbon\CarbonInterface;

/**
 * Certificador FEL. Hoy solo existe CertificadorSimulado; pasar a producción
 * es agregar la implementación del certificador que contrate el comercio,
 * sin tocar el cálculo ni el XML.
 *
 * Una ErrorCertificacion es un rechazo definitivo con un mensaje que se puede
 * mostrar a la tienda (reintentar no sirve). Cualquier otra excepción se trata
 * como falla pasajera: se registra y la cola reintenta.
 */
interface Certificador
{
    /**
     * @param  string  $xml  el DTE con los datos de emisión, sin certificar
     * @return array{uuid: string, fecha: CarbonInterface, nit_certificador: string, nombre_certificador: string}
     *
     * @throws ErrorCertificacion
     */
    public function certificar(DocumentoFiscal $documento, string $xml): array;

    /** Dirección pública para verificar el documento (la del QR), o null si no existe. */
    public function urlVerificacion(DocumentoFiscal $documento): ?string;

    /** Un documento simulado no tiene validez fiscal y el PDF lo dice. */
    public function esSimulado(): bool;
}
