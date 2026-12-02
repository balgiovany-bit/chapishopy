<?php

namespace App\Servicios\Panel;

use App\Enums\EstadoTienda;
use App\Models\Pedido;
use App\Models\Tienda;

/**
 * Puesta en marcha obligatoria: mientras una tienda nueva no abre, sus
 * secciones del panel se desbloquean en orden, cada una cuando está hecho lo
 * que la antecede. Así nadie crea productos sin categorías ni ve pedidos de
 * una tienda que todavía no vende.
 *
 * Una tienda que ya abrió alguna vez (recorrido terminado o con pedidos), o
 * que la plataforma suspendió, no tiene candados. Se llama dentro del ámbito
 * de la tienda.
 */
class ServicioDesbloqueo
{
    /** Cada grupo del panel y los pasos de la puesta en marcha que exige, en orden. */
    public const GRUPOS = [
        'categorias' => ['rubro', 'datos'],
        'catalogo' => ['rubro', 'datos', 'categorias'],
        'entregas' => ['rubro', 'datos', 'categorias', 'productos'],
        'vitrina' => ['rubro', 'datos', 'categorias', 'productos', 'envios'],
        'ventas' => ['rubro', 'datos', 'categorias', 'productos', 'envios', 'abrir'],
    ];

    private const MOTIVOS = [
        'rubro' => 'Se desbloquea al completar el tipo de tienda y los datos fiscales.',
        'datos' => 'Se desbloquea al completar el tipo de tienda y los datos fiscales.',
        'categorias' => 'Se desbloquea al crear su primera categoría.',
        'productos' => 'Se desbloquea al publicar su primer producto.',
        'envios' => 'Se desbloquea al configurar envíos y cobros.',
        'abrir' => 'Se desbloquea al abrir su tienda al público.',
    ];

    public function __construct(
        private readonly ServicioPuestaEnMarcha $puestaEnMarcha,
        private readonly ServicioAsistenteInicio $asistente,
    ) {}

    /**
     * Los grupos bloqueados, con el motivo en palabras para el comercio.
     *
     * @return array<string, string>
     */
    public function bloqueos(Tienda $tienda): array
    {
        if (! $this->enPuestaEnMarcha($tienda)) {
            return [];
        }

        $hechos = collect($this->puestaEnMarcha->pasos($tienda))->pluck('hecho', 'clave');
        $bloqueos = [];

        // El motivo es lo que desbloquea a ese grupo (su último requisito): así el
        // menú enseña el orden. A dónde ir primero lo decide el recorrido.
        foreach (self::GRUPOS as $grupo => $requisitos) {
            if (collect($requisitos)->contains(fn (string $paso) => ! $hechos[$paso])) {
                $bloqueos[$grupo] = self::MOTIVOS[end($requisitos)];
            }
        }

        return $bloqueos;
    }

    public function motivo(Tienda $tienda, string $grupo): ?string
    {
        return $this->bloqueos($tienda)[$grupo] ?? null;
    }

    private function enPuestaEnMarcha(Tienda $tienda): bool
    {
        return $tienda->estado === EstadoTienda::Borrador
            && $this->asistente->estado() !== ServicioAsistenteInicio::TERMINADO
            && ! Pedido::exists();
    }
}
