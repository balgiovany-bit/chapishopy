<?php

namespace App\Servicios\Pagos\Pasarelas;

/**
 * Qué pasarelas existen y cuál atiende cada proveedor. Hoy solo el simulador
 * (fuera de producción, salvo que se habilite). Conectar una pasarela real es
 * registrar aquí su implementación de PasarelaPagos.
 */
class ProveedoresPasarela
{
    /** @return list<string> */
    public function disponibles(): array
    {
        return config('pasarela.simulador') ? [SimuladorPasarela::PROVEEDOR] : [];
    }

    public function existe(string $proveedor): bool
    {
        return in_array($proveedor, $this->disponibles(), true);
    }

    public function para(string $proveedor): ?PasarelaPagos
    {
        return match (true) {
            $proveedor === SimuladorPasarela::PROVEEDOR && $this->existe($proveedor) => app(SimuladorPasarela::class),
            default => null,
        };
    }

    public function etiqueta(string $proveedor): string
    {
        return match ($proveedor) {
            SimuladorPasarela::PROVEEDOR => 'Simulador de pasarela (pruebas)',
            default => $proveedor,
        };
    }
}
