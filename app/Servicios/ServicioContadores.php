<?php

namespace App\Servicios;

use App\Models\Contador;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Consecutivos por tienda (regla 9): nunca MAX + 1. La fila del contador se
 * bloquea y se incrementa dentro de la transacción del llamador, así que dos
 * pedidos simultáneos nunca obtienen el mismo número.
 */
class ServicioContadores
{
    public const PEDIDOS = 'pedidos';

    public function siguiente(string $clave): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Un consecutivo solo se toma dentro de la transacción que lo usa.');
        }

        $contador = $this->bloquear($clave);
        $contador->forceFill(['valor' => $contador->valor + 1])->save();

        return $contador->valor;
    }

    private function bloquear(string $clave): Contador
    {
        $contador = Contador::where('clave', $clave)->lockForUpdate()->first();

        if ($contador !== null) {
            return $contador;
        }

        // Primera vez para esta tienda: si otra transacción lo crea a la vez, el índice
        // único lo impide y se vuelve a leer, ahora bloqueado.
        try {
            DB::transaction(fn () => Contador::create(['clave' => $clave]));
        } catch (UniqueConstraintViolationException) {
        }

        return Contador::where('clave', $clave)->lockForUpdate()->firstOrFail();
    }
}
