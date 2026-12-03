<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Enlace para restablecer la contraseña de una cuenta del equipo de
 * plataforma. Solo cambia la contraseña: el doble factor se sigue pidiendo.
 */
class EnlaceContrasenaPlataforma extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
        $this->afterCommit();
    }

    public function via(object $notificable): array
    {
        return ['mail'];
    }

    public function toMail(object $notificable): MailMessage
    {
        $url = route('plataforma.contrasena.restablecer', ['token' => $this->token, 'email' => $notificable->email]);
        $minutos = config('auth.passwords.plataforma.expire');

        return (new MailMessage)
            ->subject('Restablecer su contraseña de la plataforma')
            ->greeting('¡Hola, '.$notificable->nombre.'!')
            ->line('Recibimos una solicitud para restablecer la contraseña de su cuenta de administración de '.config('app.name').'.')
            ->action('Elegir contraseña nueva', $url)
            ->line("Este enlace caduca en {$minutos} minutos y sirve una sola vez.")
            ->line('Al entrar se le seguirá pidiendo el código de su aplicación de autenticación o uno de sus códigos de recuperación.')
            ->line('Si usted no lo solicitó, ignore este mensaje: su contraseña no cambiará. Si se repite, avise a otro superadministrador.');
    }
}
