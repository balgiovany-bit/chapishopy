<?php

namespace App\Enums;

/**
 * Cada destinatario de una campaña. Omitido: se dio de baja o dejó de tener
 * el correo confirmado entre que se programó y que le tocó. Fallido: el
 * servidor de correo lo rechazó; no se reintenta, para no repetir el correo.
 */
enum EstadoEnvioCampana: string
{
    case Pendiente = 'pendiente';
    case Enviado = 'enviado';
    case Omitido = 'omitido';
    case Fallido = 'fallido';
}
