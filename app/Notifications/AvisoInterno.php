<?php

namespace App\Notifications;

use App\Enums\TipoNotificacion;
use Illuminate\Notifications\Notification;

/**
 * Aviso de la campanita. Guarda el nombre de una ruta interna y sus
 * parámetros, nunca una URL: al abrirlo se arma el enlace con route(), así
 * que no hay redirección a sitios externos posible.
 */
class AvisoInterno extends Notification
{
    /** @param  array<string, int|string>  $parametros */
    public function __construct(
        public readonly TipoNotificacion $tipo,
        public readonly string $texto,
        public readonly string $ruta,
        public readonly array $parametros = [],
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{tipo: string, titulo: string, texto: string, ruta: string, parametros: array<string, int|string>} */
    public function toArray(object $notifiable): array
    {
        return [
            'tipo' => $this->tipo->value,
            'titulo' => $this->tipo->etiqueta(),
            'texto' => $this->texto,
            'ruta' => $this->ruta,
            'parametros' => $this->parametros,
        ];
    }
}
