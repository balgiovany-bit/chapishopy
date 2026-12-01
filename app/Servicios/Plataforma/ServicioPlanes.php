<?php

namespace App\Servicios\Plataforma;

use App\Enums\EventoAuditoria;
use App\Models\Plan;
use App\Servicios\Auditoria\ServicioAuditoria;

/**
 * Catálogo de planes. Los montos llegan validados como cadenas y se
 * normalizan a dos decimales con bcmath. Cambiar un plan aplica de inmediato a
 * sus tiendas; los límites se siguen consultando solo en ServicioLimitesPlan.
 */
class ServicioPlanes
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function crear(array $datos): Plan
    {
        $plan = new Plan(['slug' => $datos['slug']] + $this->campos($datos));
        $plan->save();

        $this->auditoria->registrar(EventoAuditoria::PlanCreado, $plan, ['precio_mensual' => $plan->precio_mensual]);

        return $plan;
    }

    public function actualizar(Plan $plan, array $datos): void
    {
        $plan->fill($this->campos($datos));
        $cambios = array_keys($plan->getDirty());
        $plan->save();

        if ($cambios !== []) {
            $this->auditoria->registrar(EventoAuditoria::PlanActualizado, $plan, ['campos' => $cambios, 'precio_mensual' => $plan->precio_mensual]);
        }
    }

    /** @return array<string, mixed> */
    private function campos(array $datos): array
    {
        $entero = fn (?string $valor) => $valor === null || $valor === '' ? null : (int) $valor;

        return [
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'] ?? null,
            'precio_mensual' => bcadd((string) $datos['precio_mensual'], '0', 2),
            'comision_porcentaje' => bcadd((string) $datos['comision_porcentaje'], '0', 2),
            'limite_productos' => $entero($datos['limite_productos'] ?? null),
            'limite_variantes_producto' => $entero($datos['limite_variantes_producto'] ?? null),
            'limite_imagenes_producto' => $entero($datos['limite_imagenes_producto'] ?? null),
            'limite_empleados' => $entero($datos['limite_empleados'] ?? null),
            'limite_campos_propios' => $entero($datos['limite_campos_propios'] ?? null),
            'orden' => (int) $datos['orden'],
            'activo' => (bool) $datos['activo'],
            'funciones' => array_values(array_unique($datos['funciones'] ?? [])),
        ];
    }
}
