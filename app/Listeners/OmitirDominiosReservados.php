<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

/**
 * No envía correo a dominios reservados que nunca existirán (RFC 2606 y 6761):
 * .test, .example, .invalid, .localhost y example.com/.net/.org. Son los de
 * las cuentas de ejemplo; con Gmail real, cada envío a ellos rebota a la
 * bandeja de la plataforma. Se quitan de To, Cc y Bcc; si no queda nadie, el
 * envío se cancela.
 */
class OmitirDominiosReservados
{
    private const TERMINACIONES = ['test', 'example', 'invalid', 'localhost'];

    private const DOMINIOS = ['example.com', 'example.net', 'example.org'];

    public function handle(MessageSending $evento): ?bool
    {
        $correo = $evento->message;
        $omitidos = 0;

        foreach (['To' => 'getTo', 'Cc' => 'getCc', 'Bcc' => 'getBcc'] as $campo => $leer) {
            $todos = $correo->{$leer}();
            $validos = array_values(array_filter($todos, fn (Address $direccion) => ! self::esReservado($direccion->getAddress())));
            $omitidos += count($todos) - count($validos);

            if (count($validos) === count($todos)) {
                continue;
            }

            $correo->getHeaders()->remove($campo);
            if ($validos !== []) {
                $correo->{strtolower($campo)}(...$validos);
            }
        }

        if ($omitidos > 0) {
            Log::info('Correo a dominios reservados omitido.', ['destinatarios_omitidos' => $omitidos]);
        }

        return $correo->getTo() === [] && $correo->getCc() === [] && $correo->getBcc() === [] ? false : null;
    }

    public static function esReservado(string $correo): bool
    {
        $dominio = strtolower(rtrim(substr((string) strrchr($correo, '@'), 1), '.'));
        $terminacion = substr((string) strrchr('.'.$dominio, '.'), 1);

        if (in_array($terminacion, self::TERMINACIONES, true)) {
            return true;
        }

        foreach (self::DOMINIOS as $reservado) {
            if ($dominio === $reservado || str_ends_with($dominio, '.'.$reservado)) {
                return true;
            }
        }

        return false;
    }
}
