<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje de una solicitud de soporte. Hereda el acceso de su solicitud. Las
 * notas internas (interno = true) solo las ve el equipo de la plataforma.
 */
class MensajeSoporte extends Model
{
    protected $table = 'mensajes_soporte';

    protected $fillable = ['cuerpo'];

    protected function casts(): array
    {
        return ['interno' => 'boolean'];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(SolicitudSoporte::class, 'solicitud_id');
    }
}
