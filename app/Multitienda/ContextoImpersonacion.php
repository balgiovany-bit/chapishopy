<?php

namespace App\Multitienda;

use App\Models\Impersonacion;

/**
 * La impersonación vigente de la petición en curso, si la hay. La fija el
 * middleware ControlarImpersonacion; la auditoría la usa para registrar al
 * administrador real detrás de cada acción.
 */
class ContextoImpersonacion
{
    private ?Impersonacion $impersonacion = null;

    public function establecer(Impersonacion $impersonacion): void
    {
        $this->impersonacion = $impersonacion;
    }

    public function limpiar(): void
    {
        $this->impersonacion = null;
    }

    public function activa(): ?Impersonacion
    {
        return $this->impersonacion;
    }

    public function hayImpersonacion(): bool
    {
        return $this->impersonacion !== null;
    }
}
