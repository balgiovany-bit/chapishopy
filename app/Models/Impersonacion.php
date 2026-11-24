<?php

namespace App\Models;

use App\Enums\MotivoFinImpersonacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de un cambio de ámbito hecho por un administrador de plataforma.
 * Lo crea y lo cierra ServicioImpersonacion; no se edita desde formularios.
 */
class Impersonacion extends Model
{
    public const MINUTOS_DURACION = 30;

    protected $table = 'impersonaciones';

    protected $fillable = ['motivo', 'ip', 'user_agent', 'inicia_en', 'expira_en'];

    protected function casts(): array
    {
        return [
            'inicia_en' => 'datetime',
            'expira_en' => 'datetime',
            'finalizada_en' => 'datetime',
            'motivo_fin' => MotivoFinImpersonacion::class,
        ];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'administrador_plataforma_id');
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
        return $this->finalizada_en === null && $this->expira_en->isFuture();
    }
}
