<?php

namespace App\Servicios\Catalogo;

use App\Models\TiendaConfiguracion;
use App\Models\Variante;
use Illuminate\Support\Collection;

/**
 * El mínimo de existencias de la tienda activa (05/12/2026: uno por tienda,
 * elegido por el usuario, sin columna nueva). Con N, la campanita avisa cuando
 * una variante baja a N o menos; con 0, solo cuando se agota. Si la tienda no
 * lo ha fijado vale el de la plataforma (plataforma.stock_bajo). «correo»
 * pide además un resumen diario al dueño.
 */
class ServicioAvisoStock
{
    public const CLAVE = 'aviso_stock';

    public const MINIMO_MAXIMO = 999;

    /** @return array{minimo: int, correo: bool} */
    public function ajustes(): array
    {
        $guardado = json_decode((string) TiendaConfiguracion::where('clave', self::CLAVE)->value('valor'), true);
        $minimo = is_array($guardado) ? ($guardado['minimo'] ?? null) : null;

        return [
            'minimo' => is_int($minimo) && $minimo >= 0 && $minimo <= self::MINIMO_MAXIMO ? $minimo : (int) config('plataforma.stock_bajo'),
            'correo' => is_array($guardado) && ($guardado['correo'] ?? false) === true,
        ];
    }

    public function minimo(): int
    {
        return $this->ajustes()['minimo'];
    }

    public function guardar(int $minimo, bool $correo): void
    {
        TiendaConfiguracion::updateOrCreate(['clave' => self::CLAVE], ['valor' => json_encode(['minimo' => $minimo, 'correo' => $correo])]);
    }

    /**
     * Variantes activas de productos a la venta con el mínimo o menos,
     * de la más escasa a la que menos.
     *
     * @return Collection<int, Variante>
     */
    public function conPocoStock(?int $limite = null): Collection
    {
        return Variante::query()
            ->select(['id', 'tienda_id', 'producto_id', 'stock', 'sku'])
            ->where('activa', true)
            ->where('stock', '<=', $this->minimo())
            ->whereHas('producto', fn ($producto) => $producto->visiblesEnVitrina())
            ->with(['producto:id,tienda_id,nombre', 'valores'])
            ->orderBy('stock')
            ->orderBy('id')
            ->when($limite !== null, fn ($consulta) => $consulta->limit($limite))
            ->get();
    }
}
