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

    public function tipoDte(): TipoDte
    {
        return match ($this) {
            self::General => TipoDte::Fact,
            self::PequenoContribuyente => TipoDte::Fpeq,
        };
    }

    /** Afiliación al IVA en el emisor del DTE (catálogo de la SAT). */
    public function afiliacionIva(): string
    {
        return match ($this) {
            self::General => 'GEN',
            self::PequenoContribuyente => 'PEQ',
        };
    }

    public function desglosaIva(): bool
    {
        return $this === self::General;
    }
}
