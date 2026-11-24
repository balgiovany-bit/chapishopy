<?php

namespace App\Multitienda;

use App\Models\Tienda;
use App\Multitienda\Excepciones\CambioDeTiendaProhibido;
use App\Multitienda\Excepciones\SinTiendaActiva;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait obligatorio para todo modelo operativo.
 *
 * - Aplica el ámbito de tienda a cada consulta.
 * - Asigna tienda_id desde el contexto al crear; nunca desde la entrada.
 * - Impide crear sin tienda activa y mover un registro a otra tienda.
 *
 * tienda_id no debe aparecer en $fillable del modelo.
 */
trait PerteneceATienda
{
    public static function bootPerteneceATienda(): void
    {
        static::addGlobalScope(new AmbitoTienda);

        static::creating(function (Model $modelo) {
            $contexto = app(ContextoTienda::class);

            if (! $contexto->tieneTienda()) {
                throw new SinTiendaActiva($modelo::class);
            }

            $asignada = $modelo->getAttribute('tienda_id');

            if ($asignada !== null && (int) $asignada !== $contexto->id()) {
                throw new CambioDeTiendaProhibido($modelo::class);
            }

            $modelo->setAttribute('tienda_id', $contexto->id());
        });

        static::updating(function (Model $modelo) {
            if ($modelo->isDirty('tienda_id')) {
                throw new CambioDeTiendaProhibido($modelo::class);
            }
        });
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }
}
