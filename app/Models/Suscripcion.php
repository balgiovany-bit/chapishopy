<?php

namespace App\Models;

use App\Enums\EstadoSuscripcion;
use Carbon\CarbonInterface;
use Database\Factories\SuscripcionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relación comercial entre la plataforma y una tienda: una vigente (la más
 * reciente) y el historial. La administra la plataforma; la tienda solo la lee.
 */
class Suscripcion extends Model
{
    /** @use HasFactory<SuscripcionFactory> */
    use HasFactory;

    protected $table = 'suscripciones';

    protected $fillable = ['estado', 'inicia_at', 'termina_at', 'prueba_hasta', 'cancelada_at', 'motivo'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoSuscripcion::class,
            'inicia_at' => 'datetime',
            'termina_at' => 'datetime',
            'prueba_hasta' => 'datetime',
            'cancelada_at' => 'datetime',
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

    /**
     * Estado real a esta hora, aunque la tarea programada aún no lo haya
     * guardado: una suscripción con la fecha cumplida está vencida, y una
     * vencida con la gracia agotada está suspendida.
     */
    public function estadoEfectivo(): EstadoSuscripcion
    {
        $estado = $this->estado;
        $fin = $estado === EstadoSuscripcion::Prueba ? ($this->prueba_hasta ?? $this->termina_at) : $this->termina_at;

        if (in_array($estado, [EstadoSuscripcion::Prueba, EstadoSuscripcion::Activa], true) && $fin?->isPast()) {
            $estado = EstadoSuscripcion::Vencida;
        }

        if ($estado === EstadoSuscripcion::Vencida
            && $fin !== null
            && $fin->copy()->addDays((int) config('plataforma.dias_gracia'))->isPast()) {
            return EstadoSuscripcion::Suspendida;
        }

        return $estado;
    }

    public function permiteOperar(): bool
    {
        return $this->estadoEfectivo()->permiteOperar();
    }

    /** Cuándo termina lo pagado (o la prueba). Nulo: no vence. */
    public function finVigencia(): ?CarbonInterface
    {
        return $this->estado === EstadoSuscripcion::Prueba ? ($this->prueba_hasta ?? $this->termina_at) : $this->termina_at;
    }

    public function finDeGracia(): ?CarbonInterface
    {
        return $this->termina_at?->copy()->addDays((int) config('plataforma.dias_gracia'));
    }
}
