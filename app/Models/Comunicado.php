<?php

namespace App\Models;

use App\Enums\TonoComunicado;
use Database\Factories\ComunicadoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aviso de la plataforma a todas las tiendas. No es dato de ninguna tienda
 * (excepción en ModelosOperativosTest). Texto plano, se imprime escapado.
 */
class Comunicado extends Model
{
    /** @use HasFactory<ComunicadoFactory> */
    use HasFactory;

    protected $table = 'comunicados';

    protected $fillable = ['titulo', 'cuerpo', 'tono', 'visible_desde', 'visible_hasta'];

    protected function casts(): array
    {
        return [
            'tono' => TonoComunicado::class,
            'visible_desde' => 'datetime',
            'visible_hasta' => 'datetime',
            'retirado_at' => 'datetime',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'creado_por');
    }

    /** Los que se muestran ahora: ya empezaron, no terminaron y no se retiraron. */
    public function scopeVigentes(Builder $consulta): void
    {
        $consulta->whereNull('retirado_at')
            ->where('visible_desde', '<=', now())
            ->where(fn ($q) => $q->whereNull('visible_hasta')->orWhere('visible_hasta', '>', now()));
    }

    public function vigente(): bool
    {
        return $this->retirado_at === null && $this->visible_desde->isPast() && ($this->visible_hasta === null || $this->visible_hasta->isFuture());
    }
}
