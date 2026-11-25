<?php

namespace App\Servicios\Vitrina;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Caché del catálogo público, por tienda.
 *
 * Cada tienda tiene una versión; toda llave la incluye. Invalidar es cambiar
 * la versión: las entradas viejas dejan de leerse y caducan solas. Así no hace
 * falta un store con etiquetas (hoy es la base de datos; Redis llega en la
 * fase 9) ni recorrer llaves.
 */
class CacheVitrina
{
    public function recordar(int $tiendaId, string $clave, Closure $calcular): mixed
    {
        $minutos = (int) config('plataforma.cache_vitrina_minutos', 10);

        if ($minutos <= 0) {
            return $calcular();
        }

        return Cache::remember($this->llave($tiendaId, $clave), now()->addMinutes($minutos), $calcular);
    }

    /**
     * Se invalida al momento y otra vez al confirmar la transacción: si una
     * petición concurrente llenó el caché con datos de antes del commit, la
     * segunda invalidación lo descarta.
     */
    public function invalidar(int $tiendaId): void
    {
        $this->nuevaVersion($tiendaId);
        DB::afterCommit(fn () => $this->nuevaVersion($tiendaId));
    }

    /**
     * Toda llave empieza con la tienda: la caché va por delante de las
     * consultas y no tiene ámbito, así que el aislamiento depende de esto.
     */
    private function llave(int $tiendaId, string $clave): string
    {
        if ($tiendaId <= 0) {
            throw new InvalidArgumentException('Una llave de caché de la vitrina exige una tienda válida.');
        }

        $version = Cache::rememberForever($this->llaveVersion($tiendaId), fn () => Str::random(10));

        return "vitrina:{$tiendaId}:{$version}:{$clave}";
    }

    private function nuevaVersion(int $tiendaId): void
    {
        Cache::forever($this->llaveVersion($tiendaId), Str::random(10));
    }

    private function llaveVersion(int $tiendaId): string
    {
        return "vitrina:{$tiendaId}:version";
    }
}
