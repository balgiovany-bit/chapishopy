<?php

namespace App\Servicios\Vitrina;

use App\Models\PuntoRetiro;
use App\Models\Tienda;
use App\Servicios\Contenido\ServicioApariencia;

/**
 * «Nuestras ubicaciones»: la ubicación principal de la tienda (Mi tienda) y
 * sus tiendas físicas activas (los puntos de retiro), para mostrarlas juntas
 * en un mapa. Vacío si el comercio la desactivó («no tengo local físico») o si
 * no registró ninguna. Corre dentro del contexto de la tienda.
 */
class UbicacionesVitrina
{
    public function __construct(private readonly ServicioApariencia $apariencia) {}

    /**
     * @return list<array{nombre: string, direccion: ?string, horario: ?string, latitud: ?string, longitud: ?string, retiro: bool}>
     */
    public function de(Tienda $tienda): array
    {
        if (! $this->apariencia->personalizacion()->mostrarUbicaciones) {
            return [];
        }

        $lista = [];
        $puntos = PuntoRetiro::where('activo', true)->with('municipio:id,nombre')->orderBy('nombre')
            ->get(['id', 'tienda_id', 'municipio_id', 'nombre', 'direccion', 'horario', 'latitud', 'longitud']);

        // La principal no se repite si una tienda física ya está en el mismo punto (esa dice además que se recoge ahí).
        $repetida = $puntos->contains(fn (PuntoRetiro $punto) => $punto->latitud !== null
            && (string) $punto->latitud === (string) $tienda->latitud && (string) $punto->longitud === (string) $tienda->longitud);

        if ($tienda->latitud !== null && $tienda->longitud !== null && ! $repetida) {
            $tienda->loadMissing('municipio:id,nombre');
            $lista[] = [
                'nombre' => $tienda->nombre,
                'direccion' => $this->direccion($tienda->direccion, $tienda->municipio?->nombre),
                'horario' => null,
                'latitud' => (string) $tienda->latitud,
                'longitud' => (string) $tienda->longitud,
                'retiro' => false,
            ];
        }

        foreach ($puntos as $punto) {
            $lista[] = [
                'nombre' => $punto->nombre,
                'direccion' => $this->direccion($punto->direccion, $punto->municipio?->nombre),
                'horario' => $punto->horario,
                'latitud' => $punto->latitud !== null ? (string) $punto->latitud : null,
                'longitud' => $punto->longitud !== null ? (string) $punto->longitud : null,
                'retiro' => true,
            ];
        }

        return $lista;
    }

    /**
     * Para el enlace del menú: si hay algo que mostrar, sin armar la lista.
     * $mostrar reemplaza lo guardado (vista previa del editor).
     */
    public function hay(Tienda $tienda, ?bool $mostrar = null): bool
    {
        return ($mostrar ?? $this->apariencia->personalizacion()->mostrarUbicaciones)
            && (($tienda->latitud !== null && $tienda->longitud !== null) || PuntoRetiro::where('activo', true)->exists());
    }

    private function direccion(?string $direccion, ?string $municipio): ?string
    {
        $partes = array_filter([$direccion, $municipio], fn (?string $parte) => $parte !== null && $parte !== '');

        return $partes === [] ? null : implode(', ', $partes);
    }
}
