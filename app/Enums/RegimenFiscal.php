<?php

namespace App\Enums;

/** El régimen decide el documento fiscal: FACT con IVA desglosado o FPEQ sin desglose. */
enum RegimenFiscal: string
{
    case General = 'general';
    case PequenoContribuyente = 'pequeno_contribuyente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::General => 'Régimen general (IVA 12 %)',
            self::PequenoContribuyente => 'Pequeño contribuyente',
        };
    }
}
