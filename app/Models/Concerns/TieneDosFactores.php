<?php

namespace App\Models\Concerns;

/**
 * Columnas y casts del doble factor (TOTP), compartidos por los usuarios de
 * tienda y los administradores de plataforma. El secreto y los códigos se
 * guardan cifrados; los códigos de recuperación, además, como hash.
 */
trait TieneDosFactores
{
    public function initializeTieneDosFactores(): void
    {
        $this->mergeCasts([
            'dos_factores_secreto' => 'encrypted',
            'dos_factores_codigos_recuperacion' => 'encrypted:array',
            'dos_factores_confirmado_en' => 'datetime',
            'dos_factores_ultimo_paso' => 'integer',
        ]);

        $this->makeHidden(['dos_factores_secreto', 'dos_factores_codigos_recuperacion', 'dos_factores_ultimo_paso']);
    }

    public function tieneDosFactoresActivos(): bool
    {
        return $this->dos_factores_confirmado_en !== null && $this->dos_factores_secreto !== null;
    }

    public function codigosRecuperacionRestantes(): int
    {
        return count($this->dos_factores_codigos_recuperacion ?? []);
    }

    /** Si la política de la plataforma obliga a este usuario a usar doble factor. */
    abstract public function exigeDosFactores(): bool;
}
