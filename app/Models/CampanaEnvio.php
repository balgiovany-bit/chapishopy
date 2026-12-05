<?php

namespace App\Models;

use App\Enums\EstadoEnvioCampana;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un destinatario de una campaña. Los crea ServicioCampanas al enviar, con el
 * correo congelado; la llave única (campana, cliente) impide repetirlo.
 */
class CampanaEnvio extends Model
{
    use PerteneceATienda;

    protected $table = 'campana_envios';

    /** Solo lo llena ServicioCampanas, nunca la entrada del usuario. */
    protected $fillable = ['campana_id', 'cliente_id', 'email'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoEnvioCampana::class,
            'enviado_at' => 'datetime',
        ];
    }

    public function campana(): BelongsTo
    {
        return $this->belongsTo(Campana::class);
    }

    public function cliente(): BelongsTo
    {
        // Una cuenta cerrada sigue apareciendo, como «Cuenta cerrada».
        return $this->belongsTo(Cliente::class)->withTrashed();
    }
}
