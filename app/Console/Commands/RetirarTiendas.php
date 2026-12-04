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
#[Signature('tiendas:retirar {--suspendidas : Todas las tiendas suspendidas} {--slug=* : Direcciones de tiendas concretas} {--motivo= : Motivo para la bitácora} {--confirmar : Retirarlas de verdad}')]
#[Description('Retira tiendas suspendidas (borrado lógico); sin --confirmar solo las muestra')]
class RetirarTiendas extends Command
{
    public function handle(ServicioTiendas $tiendas): int
    {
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
}
