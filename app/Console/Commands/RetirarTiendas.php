<?php

namespace App\Console\Commands;

use App\Enums\EstadoTienda;
use App\Models\Tienda;
use App\Servicios\Excepciones\ReglaContenido;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Retira tiendas que ya no se usan (borrado lógico, con motivo en la bitácora).
 * Sin --confirmar solo muestra lo que haría. Pensado para las tiendas antiguas
 * de la VM, que ya están suspendidas: `tiendas:retirar --suspendidas`.
 */
#[Signature('tiendas:retirar {--suspendidas : Todas las tiendas suspendidas} {--slug=* : Direcciones de tiendas concretas} {--motivo= : Motivo para la bitácora} {--confirmar : Retirarlas de verdad} {--borradores-inactivos= : Solo listar los borradores sin actividad en estos días (no retira nada)}')]
#[Description('Retira tiendas suspendidas (borrado lógico); sin --confirmar solo las muestra')]
class RetirarTiendas extends Command
{
    /** Menos que esto confunde «abandonada» con «la está armando». */
    private const DIAS_MINIMOS_BORRADOR = 30;

    public function handle(ServicioTiendas $tiendas): int
    {
        if ($this->option('borradores-inactivos') !== null) {
            return $this->listarBorradoresInactivos($tiendas);
        }

        $slugs = array_values(array_filter((array) $this->option('slug')));

        if (! $this->option('suspendidas') && $slugs === []) {
            $this->error('Indique --suspendidas o una o más --slug.');

            return self::FAILURE;
        }

        $candidatas = Tienda::query()
            ->when($slugs !== [], fn ($consulta) => $consulta->whereIn('slug', $slugs))
            ->when($this->option('suspendidas') && $slugs === [], fn ($consulta) => $consulta->where('estado', EstadoTienda::Suspendida))
            ->orderBy('id')
            ->get(['id', 'slug', 'nombre', 'estado']);

        $faltan = array_diff($slugs, $candidatas->pluck('slug')->all());
        foreach ($faltan as $slug) {
            $this->warn("No existe una tienda con la dirección {$slug}.");
        }

        $noSuspendidas = $candidatas->reject(fn (Tienda $tienda) => $tienda->estaSuspendida());
        foreach ($noSuspendidas as $tienda) {
            $this->error("{$tienda->slug} no está suspendida: no se retira.");
        }
        if ($noSuspendidas->isNotEmpty()) {
            return self::FAILURE;
        }

        if ($candidatas->isEmpty()) {
            $this->info('No hay tiendas para retirar.');

            return self::SUCCESS;
        }

        $this->table(['Id', 'Dirección', 'Nombre'], $candidatas->map(fn (Tienda $t) => [$t->id, $t->slug, $t->nombre])->all());

        if (! $this->option('confirmar')) {
            $this->info('No se retiró nada. Para retirarlas: agregue --confirmar y --motivo="…".');

            return self::SUCCESS;
        }

        $motivo = trim((string) $this->option('motivo'));
        if ($motivo === '') {
            $this->error('Retirar exige --motivo, que queda en la bitácora.');

            return self::FAILURE;
        }

        $retiradas = 0;
        foreach ($candidatas as $tienda) {
            try {
                $tiendas->retirar($tienda, $motivo);
                $retiradas++;
            } catch (ReglaContenido $error) {
                $this->error($error->getMessage());
            }
        }

        $this->info("Retiradas: {$retiradas}.");

        return $retiradas === $candidatas->count() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Hueco 7 del flujo: una tienda que se queda en borrador no tiene salida
     * automática. Esto solo la encuentra; retirarla sigue siendo decisión de
     * la plataforma, con motivo.
     */
    private function listarBorradoresInactivos(ServicioTiendas $tiendas): int
    {
        $dias = (string) $this->option('borradores-inactivos');
        if (! ctype_digit($dias) || (int) $dias < self::DIAS_MINIMOS_BORRADOR) {
            $this->error('--borradores-inactivos pide un número de días, de '.self::DIAS_MINIMOS_BORRADOR.' en adelante.');

            return self::FAILURE;
        }
        if ($this->option('confirmar')) {
            $this->error('--borradores-inactivos solo lista: no retira. Suspéndalas antes desde la plataforma, con motivo.');

            return self::FAILURE;
        }

        $borradores = $tiendas->borradoresInactivos((int) $dias);
        if ($borradores->isEmpty()) {
            $this->info("No hay borradores sin actividad en {$dias} días.");

            return self::SUCCESS;
        }

        $this->table(['Id', 'Dirección', 'Nombre', 'Alta', 'Último cambio'], $borradores->map(fn (Tienda $t) => [
            $t->id, $t->slug, $t->nombre, $t->created_at->toDateString(), $t->updated_at->toDateString(),
        ])->all());
        $this->info('No se retiró nada. Si deben irse, suspéndalas desde la plataforma con motivo y luego: tiendas:retirar --slug=… --confirmar --motivo="…".');

        return self::SUCCESS;
    }
}
