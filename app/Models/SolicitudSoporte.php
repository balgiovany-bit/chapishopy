<?php

namespace App\Models;

use App\Enums\CategoriaSolicitud;
use App\Enums\EstadoSolicitud;
use App\Enums\PrioridadSolicitud;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Solicitud de soporte o queja. Registro de plataforma, como la auditoría
 * (excepción autorizada el 27/11/2026): NO lleva el trait de ámbito para que
 * el equipo tenga una bandeja común. Del lado de la tienda se llega solo por
 * $tienda->solicitudesSoporte() y SolicitudSoportePolicy; del comprador, por
 * un enlace firmado que además verifica la tienda de la URL.
 */
class SolicitudSoporte extends Model
{
    protected $table = 'solicitudes_soporte';

    protected $fillable = ['categoria', 'asunto', 'nombre_contacto', 'email_contacto'];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaSolicitud::class,
            'estado' => EstadoSolicitud::class,
            'prioridad' => PrioridadSolicitud::class,
            'ultima_actividad_at' => 'datetime',
            'resuelta_at' => 'datetime',
        ];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class);
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeSoporte::class, 'solicitud_id');
    }

    public function asignado(): BelongsTo
    {
        return $this->belongsTo(AdministradorPlataforma::class, 'asignada_a');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }
}
