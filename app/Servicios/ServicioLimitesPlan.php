<?php

namespace App\Servicios;

use App\Enums\FuncionPlan;
use App\Enums\RolUsuario;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Tienda;
use App\Servicios\Excepciones\LimitePlanExcedido;

/**
 * Único punto donde se consultan los límites del plan. Si la verificación se
 * reparte entre controladores, con el tiempo aparecen rutas que no la hacen.
 *
 * Los métodos verificar* esperan la fila padre ya bloqueada (lockForUpdate)
 * dentro de la transacción del alta, para que dos altas simultáneas no pasen
 * ambas el límite. Las consultas de catálogo corren dentro del ámbito de la
 * tienda activa.
 */
class ServicioLimitesPlan
{
    public function planDe(Tienda $tienda): ?Plan
    {
        return $tienda->suscripcionVigente?->plan;
    }

    /**
     * Funciones de personalización que el plan vigente incluye. Sin plan, ninguna.
     *
     * @return list<FuncionPlan>
     */
    public function funcionesDe(Tienda $tienda): array
    {
        return $this->planDe($tienda)?->funcionesIncluidas() ?? [];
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

    /**
     * @throws LimitePlanExcedido
     */
    public function verificarProductoAdicional(Tienda $tiendaBloqueada): void
    {
        $limite = $this->planDe($tiendaBloqueada)?->limite_productos;

        if ($limite !== null && Producto::count() >= $limite) {
            throw new LimitePlanExcedido("Su plan permite {$limite} productos. Elimine alguno o cambie de plan.");
        }
    }

    /**
     * @throws LimitePlanExcedido
     */
    public function verificarVariantesAdicionales(Tienda $tienda, Producto $productoBloqueado, int $nuevas): void
    {
        $limite = $this->planDe($tienda)?->limite_variantes_producto;
        $actuales = $productoBloqueado->variantes()->count();

        if ($limite !== null && $actuales + $nuevas > $limite) {
            $disponibles = max(0, $limite - $actuales);

            throw new LimitePlanExcedido(
                "Su plan permite {$limite} variantes por producto. Este producto tiene {$actuales}"
                .($disponibles > 0 ? " y solo puede agregar {$disponibles} más." : ' y ya no admite más.')
            );
        }
    }

    /**
     * @throws LimitePlanExcedido
     */
    public function verificarImagenesAdicionales(Tienda $tienda, Producto $productoBloqueado, int $nuevas): void
    {
        $limite = $this->planDe($tienda)?->limite_imagenes_producto;
        $actuales = $productoBloqueado->imagenes()->count();

        if ($limite !== null && $actuales + $nuevas > $limite) {
            throw new LimitePlanExcedido("Su plan permite {$limite} imágenes por producto; este producto ya tiene {$actuales}.");
        }
    }
}
