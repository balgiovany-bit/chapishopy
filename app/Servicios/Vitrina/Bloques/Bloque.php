<?php

namespace App\Servicios\Vitrina\Bloques;

/** Una sección de la página, ya normalizada. */
final class Bloque
{
    /** @param  array<string, mixed>  $ajustes */
    public function __construct(
        public readonly string $id,
        public readonly string $tipo,
        public readonly bool $visible,
        public readonly array $ajustes,
    ) {}

    public function a(string $campo): mixed
    {
        return $this->ajustes[$campo] ?? null;
    }

    /** Texto de un campo; cadena vacía si no hay. */
    public function texto(string $campo): string
    {
        $valor = $this->ajustes[$campo] ?? '';

        return is_string($valor) ? $valor : '';
    }

    /** @return list<array<string, mixed>> */
    public function lista(string $campo): array
    {
        $valor = $this->ajustes[$campo] ?? [];

        return is_array($valor) ? $valor : [];
    }

    public function avanzado(): bool
    {
        return (bool) (EsquemaBloques::tipo($this->tipo)['avanzado'] ?? false);
    }

    public function requiereRedes(): bool
    {
        return (bool) (EsquemaBloques::tipo($this->tipo)['redes'] ?? false);
    }

    /** @return list<string> public_id de todas las imágenes del bloque */
    public function imagenes(): array
    {
        $imagenes = [];
        $campos = EsquemaBloques::tipo($this->tipo)['campos'] ?? [];

        foreach ($campos as $nombre => $campo) {
            if ($campo['tipo'] === 'imagen' && is_string($this->ajustes[$nombre] ?? null)) {
                $imagenes[] = $this->ajustes[$nombre];
            }
            if ($campo['tipo'] === 'lista') {
                foreach ($this->lista($nombre) as $elemento) {
                    foreach ($campo['campos'] as $sub => $definicion) {
                        if ($definicion['tipo'] === 'imagen' && is_string($elemento[$sub] ?? null)) {
                            $imagenes[] = $elemento[$sub];
                        }
                    }
                }
            }
        }

        return $imagenes;
    }

    /** @return array{id: string, tipo: string, visible: bool, ajustes: array<string, mixed>} */
    public function aArreglo(): array
    {
        return ['id' => $this->id, 'tipo' => $this->tipo, 'visible' => $this->visible, 'ajustes' => $this->ajustes];
    }
}
