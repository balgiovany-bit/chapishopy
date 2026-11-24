<?php

namespace App\Models;

use App\Enums\EventoAuditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Bitácora de solo inserción. La escribe ServicioAuditoria; nunca se actualiza
 * ni se borra. Incluye eventos de plataforma sin tienda, por eso no lleva el
 * ámbito de tienda: solo la plataforma la consulta.
 */
class RegistroAuditoria extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'registros_auditoria';

    protected $fillable = [
        'evento', 'guard', 'actor_id', 'sujeto_tipo', 'sujeto_id', 'datos', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'evento' => EventoAuditoria::class,
            'datos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los registros de auditoría no se modifican.'));
        static::deleting(fn () => throw new LogicException('Los registros de auditoría no se borran.'));
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class)->withTrashed();
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'administrador_plataforma_id');
    }

    public function impersonacion(): BelongsTo
    {
        return $this->belongsTo(Impersonacion::class);
    }
}
