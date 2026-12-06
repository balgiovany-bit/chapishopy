<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * «Avísame cuando haya» de un comprador sobre una variante agotada. Pendiente
 * mientras avisado_at es nulo. Lo crea, lo cancela y lo marca ServicioAvisosExistencia.
 */
class AvisoExistencia extends Model
{
    use PerteneceATienda;

    public const UPDATED_AT = null;

    protected $table = 'avisos_existencia';

    protected $fillable = ['variante_id'];

    protected function casts(): array
    {
        return ['avisado_at' => 'datetime'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class);
    }
}
