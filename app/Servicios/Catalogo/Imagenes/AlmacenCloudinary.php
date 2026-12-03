<?php

namespace App\Servicios\Catalogo\Imagenes;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Cloudinary por su API de subida firmada (SHA-1 de los parámetros más el
 * secreto), con el cliente HTTP de Laravel: sin paquete adicional.
 * El secreto nunca viaja ni se registra; solo la firma.
 */
class AlmacenCloudinary implements AlmacenImagenes
{
    private const API = 'https://api.cloudinary.com/v1_1/';

    private const CDN = 'https://res.cloudinary.com/';

    public function subir(UploadedFile $archivo, string $carpeta): string
    {
        $parametros = [
            'folder' => trim($carpeta, '/'),
            'public_id' => Str::lower((string) Str::ulid()),
            'timestamp' => (string) now()->getTimestamp(),
        ];

        $respuesta = Http::asMultipart()
            ->timeout(30)
            ->attach('file', $archivo->getContent(), 'imagen')
            ->post(self::API.$this->config('cloud_name').'/image/upload', $parametros + [
                'api_key' => $this->config('api_key'),
                'signature' => $this->firmar($parametros),
            ])
            ->throw();

        return (string) $respuesta->json('public_id');
    }

    public function eliminar(string $publicId): void
    {
        $parametros = ['public_id' => $publicId, 'timestamp' => (string) now()->getTimestamp()];

        try {
            Http::asForm()->timeout(15)->post(self::API.$this->config('cloud_name').'/image/destroy', $parametros + [
                'api_key' => $this->config('api_key'),
                'signature' => $this->firmar($parametros),
            ])->throw();
        } catch (Throwable $error) {
            // Una imagen huérfana en el CDN no debe impedir borrar el registro.
            report($error);
        }
    }

    public function url(string $publicId, int $ancho = 800): string
    {
        return self::CDN.$this->config('cloud_name')."/image/upload/f_auto,q_auto,c_limit,w_{$ancho}/".$publicId;
    }

    /** En PNG: el formato automático podría devolver JPG y perder la transparencia. */
    public function contenido(string $publicId): ?string
    {
        if (preg_match('#^tiendas/\d+/[a-z]+/[0-9a-z]{26}$#', $publicId) !== 1) {
            return null;
        }

        $respuesta = Http::timeout(20)->get(self::CDN.$this->config('cloud_name').'/image/upload/f_png,c_limit,w_800/'.$publicId);

        return $respuesta->successful() ? $respuesta->body() : null;
    }

    public function icono(string $publicId, int $lado, ?string $fondo = null): ?string
    {
        $relleno = $fondo !== null && preg_match('/^#[0-9A-Fa-f]{6}$/', $fondo) === 1 ? ',b_rgb:'.strtolower(substr($fondo, 1)) : '';

        return self::CDN.$this->config('cloud_name')."/image/upload/f_png,c_pad,w_{$lado},h_{$lado}{$relleno}/".$publicId;
    }

    /** @param  array<string, string>  $parametros */
    private function firmar(array $parametros): string
    {
        ksort($parametros);
        $cadena = collect($parametros)->map(fn ($valor, $llave) => "{$llave}={$valor}")->implode('&');

        return sha1($cadena.$this->config('api_secret'));
    }

    private function config(string $llave): string
    {
        return (string) config("services.cloudinary.{$llave}");
    }
}
