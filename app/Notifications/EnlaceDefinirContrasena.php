<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Enlace para definir o restablecer la contraseña del panel. Sirve tanto para
 * la invitación de una cuenta nueva como para "olvidé mi contraseña".
 * Va a la cola: el envío de correo nunca bloquea la petición.
 */
class EnlaceDefinirContrasena extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $token,
        public readonly bool $esInvitacion = false,
    ) {
        $this->afterCommit();
    }

    public function via(object $notificable): array
    {
        return ['mail'];
    }

    public function toMail(object $notificable): MailMessage
    {
        $url = route('panel.contrasena.restablecer', [
            'token' => $this->token,
            'email' => $notificable->getEmailForPasswordReset(),
        ]);
        $minutos = config('auth.passwords.users.expire');

        if ($this->esInvitacion) {
            return (new MailMessage)
                ->subject('Su acceso a '.config('app.name'))
                ->greeting('¡Hola, '.$notificable->nombre.'!')
                ->line('Le crearon una cuenta para administrar una tienda en '.config('app.name').'.')
                ->line('Defina su contraseña para entrar al panel.')
                ->action('Definir contraseña', $url)
                ->line("Este enlace caduca en {$minutos} minutos. Si caduca, use \"¿Olvidó su contraseña?\" en la pantalla de ingreso.");
        }

        return (new MailMessage)
            ->subject('Restablecer contraseña')
            ->greeting('¡Hola, '.$notificable->nombre.'!')
            ->line('Recibimos una solicitud para restablecer la contraseña de su cuenta.')
            ->action('Restablecer contraseña', $url)
            ->line("Este enlace caduca en {$minutos} minutos.")
            ->line('Si usted no lo solicitó, puede ignorar este mensaje: su contraseña no cambiará.');
    }
}
