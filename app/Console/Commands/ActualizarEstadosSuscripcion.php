<?php

namespace App\Console\Commands;

use App\Enums\EventoAuditoria;
use App\Models\Tienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Guarda el estado efectivo de cada suscripción vigente: activa o prueba con la
 * fecha cumplida pasa a vencida, y vencida con la gracia agotada a suspendida.
 * Idempotente: correrlo dos veces el mismo día no cambia nada la segunda vez.
 */
#[Signature('suscripciones:actualizar-estados')]
#[Description('Vence y suspende las suscripciones según sus fechas')]
class ActualizarEstadosSuscripcion extends Command
{
    public function handle(ServicioAuditoria $auditoria): int
    {
        $cambios = 0;

        Tienda::query()->with('suscripcionVigente')->chunkById(200, function ($tiendas) use ($auditoria, &$cambios) {
            foreach ($tiendas as $tienda) {
                $suscripcion = $tienda->suscripcionVigente;
                $efectivo = $suscripcion?->estadoEfectivo();

                if ($suscripcion === null || $efectivo === $suscripcion->estado) {
                    continue;
                }

                $anterior = $suscripcion->estado;
                $suscripcion->forceFill(['estado' => $efectivo])->save();
                $cambios++;

                $auditoria->registrar(
                    EventoAuditoria::SuscripcionCambiada,
                    $suscripcion,
                    ['estado_anterior' => $anterior, 'estado' => $efectivo, 'motivo' => 'Cambio automático por fecha'],
                    tiendaId: $tienda->id,
                    guard: 'sistema',
                );
            }
        });

        $this->info("Suscripciones actualizadas: {$cambios}.");

        return self::SUCCESS;
    }
}
