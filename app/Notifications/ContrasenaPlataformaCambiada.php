<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso de que la contraseña de una cuenta de plataforma se restableció por
 * correo. Si no fue la persona, se entera de inmediato.
 */
class ContrasenaPlataformaCambiada extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function via(object $notificable): array
    {
        return ['mail'];
    }

    public function toMail(object $notificable): MailMessage
    {
        return (new MailMessage)
            ->subject('Su contraseña de la plataforma cambió')
            ->greeting('¡Hola, '.$notificable->nombre.'!')
            ->line('La contraseña de su cuenta de administración de '.config('app.name').' se acaba de restablecer con el enlace enviado a este correo.')
            ->line('Las sesiones abiertas con la contraseña anterior se cerraron.')
            ->line('Si no fue usted, avise de inmediato a otro superadministrador para que desactive la cuenta.');
    }
}
