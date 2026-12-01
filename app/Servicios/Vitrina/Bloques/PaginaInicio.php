<?php

namespace App\Servicios\Vitrina\Bloques;

use App\Enums\FuncionPlan;

/**
 * La página de inicio de la vitrina como lista de secciones. Se guarda como
 * JSON en tienda_configuraciones (clave vitrina_bloques), con ámbito de tienda,
 * y se normaliza al guardar y al leer.
 */
final class PaginaInicio
{
    public const CLAVE = 'vitrina_bloques';

    /** @param  list<Bloque>  $bloques */
    private function __construct(public readonly array $bloques) {}

    public static function desdeArreglo(mixed $bloques, int $tiendaId): self
    {
        return new self(array_map(
            fn (array $b) => new Bloque($b['id'], $b['tipo'], $b['visible'], $b['ajustes']),
            (new NormalizadorBloques($tiendaId))->bloques($bloques),
        ));
    }

    /** Null si la tienda todavía no guardó su página con el editor. */
    public static function desdeJson(?string $json, int $tiendaId): ?self
    {
        $datos = is_string($json) && $json !== '' ? json_decode($json, true) : null;

        return is_array($datos) && is_array($datos['bloques'] ?? null) ? self::desdeArreglo($datos['bloques'], $tiendaId) : null;
    }

    /** @return array{version: int, bloques: list<array<string, mixed>>} */
    public function aArreglo(): array
    {
        return ['version' => 1, 'bloques' => array_map(fn (Bloque $b) => $b->aArreglo(), $this->bloques)];
    }

    public function aJson(): string
    {
        return json_encode($this->aArreglo(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return list<Bloque> */
    public function visibles(): array
    {
        return array_values(array_filter($this->bloques, fn (Bloque $b) => $b->visible));
    }

    /**
     * Lo que se muestra con el plan vigente. Sin «secciones avanzadas» quedan
     * los tipos básicos y hasta MAXIMO_BLOQUES_PLAN_BASICO; sin redes, ningún
     * llamado a WhatsApp. Lo guardado no se toca: al subir de plan reaparece.
     *
     * @param  list<FuncionPlan>  $funciones
     */
    public function limitadaA(array $funciones): self
    {
        $avanzadas = in_array(FuncionPlan::SeccionesPortada, $funciones, true);
        $redes = in_array(FuncionPlan::RedesYWhatsApp, $funciones, true);

        $permitidos = array_values(array_filter(
            $this->visibles(),
            fn (Bloque $b) => ($avanzadas || ! $b->avanzado()) && ($redes || ! $b->requiereRedes()),
        ));

        return new self($avanzadas ? $permitidos : array_slice($permitidos, 0, EsquemaBloques::MAXIMO_BLOQUES_PLAN_BASICO));
    }

    /** @return list<string> */
    public function imagenes(): array
    {
        return array_values(array_unique(array_merge([], ...array_map(fn (Bloque $b) => $b->imagenes(), $this->bloques))));
    }
}
