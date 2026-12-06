<?php

namespace App\Servicios\Vitrina;

use App\Enums\TipoCorreo;
use App\Models\AvisoExistencia;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Variante;
use App\Servicios\Correos\ServicioCorreos;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * «Avísame cuando haya» en la tienda activa. Se pide solo sobre una variante
 * agotada de un producto a la venta de esta tienda (el ámbito de tienda lo
 * asegura). avisarDisponibles() lo corre la tarea programada: no importa por
 * dónde volvió el stock (entrada, ajuste, devolución o cancelación).
 */
class ServicioAvisosExistencia
{
    public const MAXIMO = 50;

    /** Pedirlo otra vez no duplica; si ya se había avisado, vuelve a quedar pendiente. */
    public function pedir(Cliente $cliente, int $varianteId): void
    {
        $variante = Variante::where('activa', true)
            ->whereKey($varianteId)
            ->whereHas('producto', fn ($productos) => $productos->visiblesEnVitrina()->where('solo_vitrina', false))
            ->firstOrFail(['id', 'tienda_id', 'producto_id', 'stock']);

        if ($variante->stock > 0) {
            throw ValidationException::withMessages(['variante_id' => 'Esta opción tiene existencias: puede comprarla ya.'])->errorBag('aviso');
        }

        $existente = AvisoExistencia::where('cliente_id', $cliente->id)->where('variante_id', $variante->id)->first();
        if ($existente !== null) {
            if ($existente->avisado_at !== null) {
                $existente->avisado_at = null;
                $existente->save();
            }

            return;
        }

        if ($this->pendientes($cliente)->count() >= self::MAXIMO) {
            throw ValidationException::withMessages(['variante_id' => 'Ya tiene '.self::MAXIMO.' avisos pendientes. Cancele alguno en su cuenta para pedir otro.'])->errorBag('aviso');
        }

        $aviso = new AvisoExistencia(['variante_id' => $variante->id]);
        $aviso->cliente_id = $cliente->id;

        try {
            $aviso->save();
        } catch (UniqueConstraintViolationException) {
            // El otro clic ya lo guardó.
        }
    }

    public function cancelar(AvisoExistencia $aviso): void
    {
        $aviso->delete();
    }

    /** @return Collection<int, AvisoExistencia> los pendientes, con su producto y su opción, para la cuenta */
    public function pendientesDe(Cliente $cliente): Collection
    {
        return $this->pendientes($cliente)
            ->with(['variante:id,tienda_id,producto_id', 'variante.valores', 'variante.producto:id,tienda_id,nombre,slug'])
            ->latest('id')
            ->limit(self::MAXIMO)
            ->get(['id', 'tienda_id', 'cliente_id', 'variante_id', 'created_at']);
    }

    /** @return list<int> variantes de este producto con aviso pendiente del comprador */
    public function variantesPendientes(Cliente $cliente, Producto $producto): array
    {
        return $this->pendientes($cliente)
            ->whereHas('variante', fn ($variantes) => $variantes->where('producto_id', $producto->id))
            ->pluck('variante_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Encola un correo por cada aviso pendiente cuya variante ya tiene stock.
     * Cada aviso se reclama con una actualización condicional antes de
     * encolar: si dos corridas coinciden, solo una lo toma.
     */
    public function avisarDisponibles(): int
    {
        $encolados = 0;

        AvisoExistencia::whereNull('avisado_at')
            ->whereHas('cliente')
            ->whereHas('variante', fn ($variantes) => $variantes->where('activa', true)->where('stock', '>', 0)
                ->whereHas('producto', fn ($productos) => $productos->visiblesEnVitrina()))
            ->select(['id', 'tienda_id'])
            ->chunkById(200, function (Collection $avisos) use (&$encolados) {
                foreach ($avisos as $aviso) {
                    $tomado = AvisoExistencia::whereKey($aviso->id)->whereNull('avisado_at')->update(['avisado_at' => now()]);
                    if ($tomado === 1) {
                        ServicioCorreos::encolar(TipoCorreo::ProductoDisponible, (int) $aviso->tienda_id, (int) $aviso->id);
                        $encolados++;
                    }
                }
            });

        return $encolados;
    }

    /** Si al enviar ya no hay (se vendió en esos minutos), el aviso vuelve a quedar pendiente. */
    public function devolverAPendiente(AvisoExistencia $aviso): void
    {
        AvisoExistencia::whereKey($aviso->id)->update(['avisado_at' => null]);
    }

    private function pendientes(Cliente $cliente)
    {
        return AvisoExistencia::where('cliente_id', $cliente->id)->whereNull('avisado_at');
    }
}
