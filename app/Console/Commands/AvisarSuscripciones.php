<?php

namespace App\Console\Commands;

use App\Enums\AvisoSuscripcion;
use App\Enums\TipoCorreo;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Servicios\Correos\ServicioCorreos;
use Illuminate\Console\Command;

/**
 * Avisa al dueño antes y después del vencimiento de su suscripción: 7 días,
 * 1 día, al vencer (gracia) y al suspenderse. La suscripción se marca con una
 * actualización condicional (solo si el aviso guardado es anterior) antes de
 * encolar el correo: dos corridas a la vez no lo mandan dos veces, y nunca se
 * manda un aviso anterior al último enviado.
 */
class AvisarSuscripciones extends Command
{
    protected $signature = 'suscripciones:avisar';

    protected $description = 'Avisa a los dueños de las suscripciones por vencer, vencidas y suspendidas';

    public function handle(): int
    {
        $ahora = now();
        $enviados = 0;

        Tienda::query()->with('suscripcionVigente')->chunkById(200, function ($tiendas) use ($ahora, &$enviados) {
            foreach ($tiendas as $tienda) {
                $suscripcion = $tienda->suscripcionVigente;
                $aviso = $suscripcion ? AvisoSuscripcion::correspondiente($suscripcion, $ahora) : null;

                if ($aviso === null || $suscripcion->aviso_enviado === $aviso->value) {
                    continue;
                }

                $marcado = Suscripcion::whereKey($suscripcion->id)
                    ->where(fn ($q) => $q->whereNull('aviso_enviado')->orWhereIn('aviso_enviado', $aviso->anteriores()))
                    ->update(['aviso_enviado' => $aviso->value]);

                if ($marcado === 1) {
                    ServicioCorreos::encolar(TipoCorreo::AvisoSuscripcion, $tienda->id, $suscripcion->id);
                    $enviados++;
                }
            }
        });

        $this->info("Avisos encolados: {$enviados}.");

        return self::SUCCESS;
    }
}
