<?php

namespace App\Servicios\Plataforma;

use App\Enums\EstadoTienda;
use App\Enums\RubroTienda;
use App\Models\Tienda;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Directorio público de tiendas. Solo datos de la cuenta de la tienda
 * (nombre, enlace, descripción, rubro), nunca datos operativos: no necesita
 * ámbito. Solo tiendas publicadas y con la suscripción al día. Se guarda en
 * caché como arreglos simples (la lista blanca de la caché no admite modelos
 * de tienda) durante unos minutos.
 */
class ServicioDirectorio
{
    private const MINUTOS_CACHE = 5;

    /** @return Collection<int, array{nombre: string, slug: string, descripcion: ?string, rubro: ?string}> */
    public function tiendas(?RubroTienda $rubro = null): Collection
    {
        $todas = collect(Cache::remember('directorio:tiendas', now()->addMinutes(self::MINUTOS_CACHE), fn () => $this->calcular()));

        return $rubro === null ? $todas : $todas->where('rubro', $rubro->value)->values();
    }

    /** @return list<array{nombre: string, slug: string, descripcion: ?string, rubro: ?string}> */
    private function calcular(): array
    {
        return Tienda::where('estado', EstadoTienda::Activa)
            ->with('suscripcionVigente')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'slug', 'descripcion', 'rubro', 'estado'])
            ->filter(fn (Tienda $tienda) => $tienda->suscripcionVigente?->permiteOperar() === true)
            ->map(fn (Tienda $tienda) => [
                'nombre' => $tienda->nombre,
                'slug' => $tienda->slug,
                'descripcion' => $tienda->descripcion,
                'rubro' => $tienda->rubro?->value,
            ])
            ->values()
            ->all();
    }
}
