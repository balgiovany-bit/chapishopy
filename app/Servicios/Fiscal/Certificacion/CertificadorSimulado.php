<?php

namespace App\Servicios\Fiscal\Certificacion;

use App\Models\DocumentoFiscal;
use Illuminate\Support\Str;

/**
 * Certificación local, sin contrato ni NIT de certificador: genera el número
 * de autorización (UUID) y la fecha como lo haría un certificador. El
 * documento resultante no tiene validez fiscal y así se indica en el PDF.
 */
class CertificadorSimulado implements Certificador
{
    public function certificar(DocumentoFiscal $documento, string $xml): array
    {
        return [
            'uuid' => Str::upper((string) Str::uuid()),
            'fecha' => now(),
            'nit_certificador' => (string) config('fel.certificador.nit'),
            'nombre_certificador' => (string) config('fel.certificador.nombre'),
        ];
    }

    public function urlVerificacion(DocumentoFiscal $documento): ?string
    {
        return null;
    }

    public function esSimulado(): bool
    {
        return true;
    }
}
