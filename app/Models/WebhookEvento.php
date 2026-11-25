<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

/**
 * Bitácora de los avisos de la pasarela. El índice único del evento hace que
 * uno entregado dos veces se procese una. El payload se guarda sin firma ni
 * token. Solo se inserta y se marca como procesado.
 */
class WebhookEvento extends Model
{
    use PerteneceATienda;

    protected $table = 'webhook_eventos';

    protected $fillable = ['proveedor', 'evento_externo_id', 'tipo', 'payload', 'firma_valida', 'error'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'firma_valida' => 'boolean',
            'procesado_at' => 'datetime',
        ];
    }
}
