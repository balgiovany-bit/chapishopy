<?php

namespace App\Multitienda;

use App\Models\Tienda;
use Closure;

/**
 * La tienda activa de la petición o del job en curso.
 *
 * Se registra como instancia "scoped": vive lo que dura una petición o un job y
 * se descarta después, así que un contexto nunca se filtra al siguiente.
 * En el panel lo fija el middleware a partir del usuario autenticado; jamás se
 * toma de la petición.
 */
class ContextoTienda
{
    private ?Tienda $tienda = null;

    public function establecer(Tienda $tienda): void
    {
        $this->tienda = $tienda;
    }

    public function limpiar(): void
    {
        $this->tienda = null;
    }

    public function tieneTienda(): bool
    {
        return $this->tienda !== null;
    }

    public function tienda(): ?Tienda
    {
        return $this->tienda;
    }

    public function id(): ?int
    {
        return $this->tienda?->getKey();
    }

    /**
     * Cambia de ámbito solo durante la ejecución del callback y restaura el
     * anterior aunque el callback falle. Es la única forma de operar sobre
     * otra tienda: no existe forma de consultar sin ámbito.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function ejecutarEn(Tienda $tienda, Closure $callback): mixed
    {
        $anterior = $this->tienda;
        $this->tienda = $tienda;

        try {
            return $callback();
        } finally {
            $this->tienda = $anterior;
        }
    }
}
