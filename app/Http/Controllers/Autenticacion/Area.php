<?php

namespace App\Http\Controllers\Autenticacion;

/**
 * Lo que distingue a un área autenticada de otra: su guard y el prefijo de sus
 * rutas. Los controladores de autenticación comparten lógica y solo cambian esto.
 */
trait Area
{
    abstract protected function guard(): string;

    /** Prefijo de rutas y vistas: "panel" o "plataforma". */
    abstract protected function area(): string;

    protected function ruta(string $nombre, mixed $parametros = []): string
    {
        return route($this->area().'.'.$nombre, $parametros);
    }

    /** @return array<string, mixed> */
    protected function datosArea(): array
    {
        return ['area' => $this->area()];
    }
}
