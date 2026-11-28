<?php

namespace App\Servicios\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\TonoComunicado;
use App\Models\AdministradorPlataforma;
use App\Models\Comunicado;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Comunicados a los comercios. Los vigentes se leen en cada página del panel,
 * así que se guardan en caché un minuto (como arreglos: la lista blanca de la
 * caché no admite este modelo) y se borra al publicar o retirar.
 */
class ServicioComunicados
{
    private const LLAVE = 'comunicados:vigentes';

    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function publicar(array $datos, AdministradorPlataforma $autor): Comunicado
    {
        $comunicado = new Comunicado([
            'titulo' => $datos['titulo'],
            'cuerpo' => $datos['cuerpo'],
            'tono' => TonoComunicado::from($datos['tono']),
            'visible_desde' => $datos['visible_desde'] ?? now(),
            'visible_hasta' => $datos['visible_hasta'] ?? null,
        ]);
        $comunicado->forceFill(['creado_por' => $autor->id])->save();

        Cache::forget(self::LLAVE);
        $this->auditoria->registrar(EventoAuditoria::ComunicadoPublicado, $comunicado, ['titulo' => $comunicado->titulo]);

        return $comunicado;
    }

    public function retirar(Comunicado $comunicado): void
    {
        if ($comunicado->retirado_at !== null) {
            return;
        }

        $comunicado->forceFill(['retirado_at' => now()])->save();
        Cache::forget(self::LLAVE);
        $this->auditoria->registrar(EventoAuditoria::ComunicadoRetirado, $comunicado, ['titulo' => $comunicado->titulo]);
    }

    /** @return Collection<int, array{id: int, titulo: string, cuerpo: string, tono: TonoComunicado}> */
    public function vigentes(): Collection
    {
        $filas = Cache::remember(self::LLAVE, now()->addMinute(), fn () => Comunicado::vigentes()
            ->orderByDesc('visible_desde')
            ->limit(3)
            ->get(['id', 'titulo', 'cuerpo', 'tono'])
            ->map(fn (Comunicado $c) => ['id' => $c->id, 'titulo' => $c->titulo, 'cuerpo' => $c->cuerpo, 'tono' => $c->tono->value])
            ->all());

        return collect($filas)->map(fn (array $fila) => ['tono' => TonoComunicado::from($fila['tono'])] + $fila);
    }
}
