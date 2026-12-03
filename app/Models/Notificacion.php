<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;

/**
 * Aviso de la campanita. Es la notificación de base de datos de Laravel con
 * la tabla en español. No lleva ámbito de tienda: pertenece a su destinatario
 * y solo se consulta por su relación (User o AdministradorPlataforma).
 */
class Notificacion extends DatabaseNotification
{
    protected $table = 'notificaciones';

    /** Las columnas que llena el canal "database" de Laravel (incluido el uuid). */
    protected $fillable = ['id', 'type', 'data', 'read_at'];

    protected $guarded = ['*'];
}
