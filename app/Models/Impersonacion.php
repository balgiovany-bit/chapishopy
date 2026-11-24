<?php

namespace App\Models;

use App\Enums\MotivoFinImpersonacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de un cambio de ámbito hecho por un administrador de plataforma.
 * Solo se inserta y se cierra, siempre desde ServicioImpersonacion.
 */
class Impersonacion extends Model
{
    public const MINUTOS_DURACION = 30;

    protected $table = 'impersonaciones';

    protected $fillable = ['motivo', 'ip', 'user_agent', 'iniciada_at', 'expira_at'];

    protected function casts(): array
    {
        return [
            'iniciada_at' => 'datetime',
            'expira_at' => 'datetime',
            'terminada_at' => 'datetime',
            'motivo_fin' => MotivoFinImpersonacion::class,
        ];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'administrador_id');
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function estaVigente(): bool
    {
        return $this->terminada_at === null && $this->expira_at->isFuture();
    }
}
