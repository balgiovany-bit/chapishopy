<?php

namespace App\Servicios\Plataforma;

use App\Enums\PeriodoEstadisticas;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Dinero;
use App\Servicios\Panel\ServicioEstadisticas;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Las estadísticas de los comercios, sumadas para la plataforma. No existe
 * forma de consultar sin ámbito de tienda: se recorre tienda por tienda dentro
 * de su ámbito con el mismo ServicioEstadisticas del panel y solo se suman
 * números. No sale ninguna fila ni nombre de un comercio (ni sus más
 * vendidos); el detalle de una tienda se ve entrando como soporte. Las tiendas
 * de ejemplo se suman solo si se pide. Diez minutos en caché.
 */
class ServicioEstadisticasPlataforma
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioEstadisticas $estadisticas,
    ) {}

    /** @return array<string, mixed> */
    public function para(PeriodoEstadisticas $periodo, bool $conEjemplo = false): array
    {
        $llave = 'plataforma:estadisticas:'.$periodo->value.($conEjemplo ? ':con-ejemplo' : '');

        $guardado = Cache::remember($llave, now()->addMinutes(10), fn () => $this->paraCache($this->calcular($periodo, $conEjemplo)));

        return $this->desdeCache($guardado, $periodo);
    }

    /**
     * La caché solo deja volver las clases de cache.serializable_classes: las
     * fechas viajan como texto y el periodo no se guarda (es el de la llave).
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function paraCache(array $datos): array
    {
        unset($datos['periodo']);
        $datos['desde'] = $datos['desde']->toIso8601String();
        $datos['hasta'] = $datos['hasta']->toIso8601String();

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $guardado
     * @return array<string, mixed>
     */
    private function desdeCache(array $guardado, PeriodoEstadisticas $periodo): array
    {
        $zona = (string) config('app.zona_horaria_visual');

        return [
            'periodo' => $periodo,
            'desde' => CarbonImmutable::parse($guardado['desde'])->setTimezone($zona),
            'hasta' => CarbonImmutable::parse($guardado['hasta'])->setTimezone($zona),
        ] + $guardado;
    }

    /** @return array<string, mixed> */
    private function calcular(PeriodoEstadisticas $periodo, bool $conEjemplo): array
    {
        $ahora = CarbonImmutable::now();
        $total = null;
        $revisadas = $conVentas = 0;

        Tienda::query()
            ->when(! $conEjemplo, fn ($consulta) => $consulta->whereNotIn('slug', DatosDemostracion::slugs()))
            ->orderBy('id')
            ->each(function (Tienda $tienda) use ($periodo, $ahora, &$total, &$revisadas, &$conVentas) {
                $datos = $this->contexto->ejecutarEn($tienda, fn () => $this->estadisticas->para($periodo, $ahora));
                unset($datos['productos']);
                $revisadas++;
                $conVentas += $datos['ventas']['pedidos'] > 0 ? 1 : 0;
                $total = $total === null ? $datos : $this->sumar($total, $datos);
            });

        $total ??= $this->contexto->ejecutarEn(new Tienda, fn () => $this->vacio($periodo, $ahora));
        $total['ventas']['ticket'] = $total['ventas']['pedidos'] === 0
            ? '0.00'
            : Dinero::redondear(bcdiv($total['ventas']['total'], (string) $total['ventas']['pedidos'], 6));
        $total['ganancia']['margen'] = bccomp($total['ganancia']['ventas'], '0', 2) === 0
            ? null
            : $this->porcentaje($total['ganancia']['ganancia'], $total['ganancia']['ventas']);
        $total['serie'] = $this->proporciones($total['serie']);
        $total['tiendas'] = ['revisadas' => $revisadas, 'conVentas' => $conVentas];

        return $total;
    }

    /**
     * Suma campo por campo: montos con bcmath, conteos como enteros. Los
     * textos y fechas (periodo, etiquetas de la serie) quedan los del primero.
     *
     * @param  array<mixed>  $a
     * @param  array<mixed>  $b
     * @return array<mixed>
     */
    private function sumar(array $a, array $b): array
    {
        foreach ($b as $clave => $valor) {
            if (! array_key_exists($clave, $a) || in_array($clave, ['etiqueta', 'detalle', 'proporcion', 'margen', 'ticket'], true)) {
                continue;
            }
            if (is_array($valor) && is_array($a[$clave])) {
                $a[$clave] = $this->sumar($a[$clave], $valor);
            } elseif (is_int($valor) && is_int($a[$clave])) {
                $a[$clave] += $valor;
            } elseif (is_string($valor) && is_string($a[$clave]) && preg_match('/^-?\d+\.\d{2}$/', $valor) === 1) {
                $a[$clave] = Dinero::sumar($a[$clave], $valor);
            }
        }

        return $a;
    }

    /**
     * Sin ninguna tienda que revisar: la misma forma, en cero. Se calcula con
     * el servicio del panel en un ámbito vacío (una tienda sin guardar, sin id),
     * así que ninguna consulta encuentra filas.
     *
     * @return array<string, mixed>
     */
    private function vacio(PeriodoEstadisticas $periodo, CarbonImmutable $ahora): array
    {
        $datos = $this->estadisticas->para($periodo, $ahora);
        unset($datos['productos']);

        return $datos;
    }

    /**
     * @param  list<array{monto: string, pedidos: int, proporcion: int}>  $serie
     * @return list<array<string, mixed>>
     */
    private function proporciones(array $serie): array
    {
        $maximo = array_reduce($serie, fn (string $max, array $punto) => Dinero::maximo($max, $punto['monto']), '0.00');

        return array_map(fn (array $punto) => ['proporcion' => bccomp($maximo, '0', 2) === 0
            ? 0
            : (int) bcdiv(bcmul($punto['monto'], '100', 2), $maximo, 0)] + $punto, $serie);
    }

    private function porcentaje(string $parte, string $total): string
    {
        $exacto = bcdiv(bcmul($parte, '100', 6), $total, 6);

        return str_starts_with($exacto, '-') ? bcsub($exacto, '0.05', 1) : bcadd($exacto, '0.05', 1);
    }
}
