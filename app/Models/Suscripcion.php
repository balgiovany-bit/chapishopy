<?php

namespace App\Models;

use App\Enums\EstadoSuscripcion;
use Database\Factories\SuscripcionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relación comercial entre la plataforma y una tienda. La administra la
 * plataforma; la tienda solo la lee a través de Tienda::suscripcionVigente.
 */
class Suscripcion extends Model
{
    /** @use HasFactory<SuscripcionFactory> */
    use HasFactory;

    protected $table = 'suscripciones';

    protected $fillable = ['estado', 'inicia_en', 'vence_en', 'cancelada_en'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoSuscripcion::class,
            'inicia_en' => 'datetime',
            'vence_en' => 'datetime',
            'cancelada_en' => 'datetime',
        ];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function permiteOperar(): bool
    {
        if (! $this->estado->permiteOperar()) {
            return false;
        }

        return $this->vence_en === null || $this->vence_en->isFuture();
    }

    /** Estado real: una suscripción activa con la fecha vencida se considera vencida. */
    public function estadoEfectivo(): EstadoSuscripcion
    {
        if ($this->estado->permiteOperar() && ! $this->permiteOperar()) {
            return EstadoSuscripcion::Vencida;
        }

        return $this->estado;
    }
}
