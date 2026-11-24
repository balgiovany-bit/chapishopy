<?php

namespace App\Servicios;

use App\Enums\RolUsuario;
use App\Models\Plan;
use App\Models\Tienda;
use App\Servicios\Excepciones\LimitePlanExcedido;

/**
 * Único punto donde se consultan los límites del plan. Si la verificación se
 * reparte entre controladores, con el tiempo aparecen rutas que no la hacen.
 *
 * Los métodos que verifican antes de crear esperan recibir la tienda ya
 * bloqueada (lockForUpdate) dentro de la transacción del alta, para que dos
 * altas simultáneas no pasen ambas el límite.
 */
class ServicioLimitesPlan
{
    public function planDe(Tienda $tienda): ?Plan
    {
        return $tienda->suscripcionVigente?->plan;
    }

    /** Empleados activos: todos los usuarios de la tienda menos el dueño. */
    public function empleadosActivos(Tienda $tienda): int
    {
        return $tienda->usuarios()
            ->where('activo', true)
            ->where('rol', '!=', RolUsuario::Dueno)
            ->count();
    }

    /**
     * @throws LimitePlanExcedido
     */
    public function verificarEmpleadoAdicional(Tienda $tiendaBloqueada): void
    {
        $limite = $this->planDe($tiendaBloqueada)?->limite_empleados;

        if ($limite !== null && $this->empleadosActivos($tiendaBloqueada) >= $limite) {
            throw new LimitePlanExcedido(
                "Su plan permite {$limite} ".($limite === 1 ? 'empleado activo' : 'empleados activos')
                .'. Desactive uno o cambie de plan.'
            );
        }
    }
}
