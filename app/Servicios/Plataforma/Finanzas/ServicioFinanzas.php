<?php

namespace App\Servicios\Plataforma\Finanzas;

use App\Enums\CategoriaGasto;
use App\Enums\EstadoSuscripcion;
use App\Enums\EventoAuditoria;
use App\Enums\PeriodicidadGasto;
use App\Models\AdministradorPlataforma;
use App\Models\CobroSuscripcion;
use App\Models\GastoPlataforma;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Dinero;
use App\Servicios\Excepciones\ReglaOferta;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Finanzas de la plataforma para la dirección: lo que cobra (suscripciones)
 * contra lo que paga (gastos), todo en quetzales.
 *
 * - Balance de un mes: cobros no anulados con fecha en el mes, menos el peso
 *   mensual de cada gasto vigente. Se redondea una sola vez, al total.
 * - Proyección: lo que debería entrar cada mes con las suscripciones de pago
 *   activas de hoy, sin las tiendas de demostración.
 * - Diagnóstico de una oferta: cuánto se deja de cobrar, cuántas tiendas
 *   nuevas harían falta y un veredicto. Se calcula al momento; no se guarda.
 *
 * Las comisiones por venta se muestran como dato aparte: hoy no se cobran,
 * así que no entran al balance.
 */
class ServicioFinanzas
{
    /** Más allá de esta proporción de tiendas nuevas por cada una que ya paga, la oferta no se recupera de forma realista. */
    private const TOPE_TIENDAS_NUEVAS = 2;

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ContextoTienda $contexto,
    ) {}

    /** @return array{mes: CarbonImmutable, cobrado: string, cobros: int, gastos: string, balance: string, por_categoria: Collection<int, array{categoria: CategoriaGasto, monto: string}>} */
    public function resumenMes(CarbonInterface $mes): array
    {
        $mes = CarbonImmutable::parse($mes)->startOfMonth();

        $cobros = CobroSuscripcion::vigentes()->whereBetween('cobrado_el', [$mes->toDateString(), $mes->endOfMonth()->toDateString()]);
        $cobrado = bcadd((string) ((clone $cobros)->sum('monto') ?: '0'), '0', 2);

        $pesos = GastoPlataforma::vigentesEn($mes)->get(['id', 'categoria', 'monto', 'moneda', 'tipo_cambio', 'periodicidad', 'vigente_desde'])
            ->map(fn (GastoPlataforma $g) => ['categoria' => $g->categoria, 'peso' => $g->pesoEnMes($mes)]);

        $gastos = Dinero::redondear($pesos->reduce(fn (string $suma, array $p) => bcadd($suma, $p['peso'], 6), '0'));

        $porCategoria = $pesos->groupBy(fn (array $p) => $p['categoria']->value)
            ->map(fn (Collection $grupo) => [
                'categoria' => $grupo->first()['categoria'],
                'monto' => Dinero::redondear($grupo->reduce(fn (string $s, array $p) => bcadd($s, $p['peso'], 6), '0')),
            ])
            ->filter(fn (array $fila) => bccomp($fila['monto'], '0', 2) > 0)
            ->sort(fn (array $a, array $b) => bccomp($b['monto'], $a['monto'], 2))
            ->values();

        return [
            'mes' => $mes,
            'cobrado' => $cobrado,
            'cobros' => (clone $cobros)->count(),
            'gastos' => $gastos,
            'balance' => bcsub($cobrado, $gastos, 2),
            'por_categoria' => $porCategoria,
        ];
    }

    /** Cobros no anulados del mes, para el detalle del reporte. @return Collection<int, CobroSuscripcion> */
    public function cobrosDelMes(CarbonInterface $mes): Collection
    {
        $mes = CarbonImmutable::parse($mes)->startOfMonth();

        return CobroSuscripcion::vigentes()
            ->with(['tienda:id,nombre', 'plan:id,nombre'])
            ->whereBetween('cobrado_el', [$mes->toDateString(), $mes->endOfMonth()->toDateString()])
            ->orderBy('cobrado_el')->orderBy('id')
            ->get(['id', 'tienda_id', 'plan_id', 'monto', 'cobrado_el', 'metodo', 'referencia']);
    }

    /** Gastos que pesan en el mes, con su peso en quetzales ya redondeado. @return Collection<int, array{gasto: GastoPlataforma, peso: string}> */
    public function gastosDelMes(CarbonInterface $mes): Collection
    {
        $mes = CarbonImmutable::parse($mes)->startOfMonth();

        return GastoPlataforma::vigentesEn($mes)->orderBy('categoria')->orderBy('concepto')->get()
            ->map(fn (GastoPlataforma $g) => ['gasto' => $g, 'peso' => Dinero::redondear($g->pesoEnMes($mes))])
            ->filter(fn (array $fila) => bccomp($fila['peso'], '0', 2) > 0)
            ->values();
    }

    /** Los últimos meses, del más viejo al actual. @return list<array<string, mixed>> */
    public function serie(int $meses = 6): array
    {
        $actual = CarbonImmutable::now()->startOfMonth();

        return array_map(fn (int $atras) => $this->resumenMes($actual->subMonthsNoOverflow($atras)), range($meses - 1, 0));
    }

    /**
     * Lo que debería entrar cada mes con las suscripciones de hoy. Cuenta solo
     * las de pago en estado activo (efectivo, no el guardado); las de prueba se
     * informan aparte. Las tiendas de demostración no cuentan.
     *
     * @return array{ingreso_mensual: string, tiendas_pagando: int, tiendas_en_prueba: int, gastos_mensuales: string, margen: string, tiendas_para_equilibrio: int, por_plan: Collection<int, array{plan: Plan, tiendas: int, en_prueba: int, ingreso: string}>}
     */
    public function proyeccion(): array
    {
        $porPlan = [];
        $ingreso = '0.00';
        $pagando = 0;
        $enPrueba = 0;

        Tienda::whereNotIn('slug', DatosDemostracion::slugs())
            ->with('suscripcionVigente.plan:id,nombre,precio_mensual,orden')
            ->lazyById(200, 'id')
            ->each(function (Tienda $tienda) use (&$porPlan, &$ingreso, &$pagando, &$enPrueba) {
                $suscripcion = $tienda->suscripcionVigente;
                if ($suscripcion?->plan === null) {
                    return;
                }

                $plan = $suscripcion->plan;
                $estado = $suscripcion->estadoEfectivo();
                $porPlan[$plan->id] ??= ['plan' => $plan, 'tiendas' => 0, 'en_prueba' => 0, 'ingreso' => '0.00'];

                if ($estado === EstadoSuscripcion::Prueba) {
                    $porPlan[$plan->id]['en_prueba']++;
                    $enPrueba++;
                } elseif ($estado === EstadoSuscripcion::Activa && ! $plan->esGratuito()) {
                    $porPlan[$plan->id]['tiendas']++;
                    $porPlan[$plan->id]['ingreso'] = bcadd($porPlan[$plan->id]['ingreso'], (string) $plan->precio_mensual, 2);
                    $ingreso = bcadd($ingreso, (string) $plan->precio_mensual, 2);
                    $pagando++;
                }
            });

        $gastos = $this->gastosRecurrentes();
        $margen = bcsub($ingreso, $gastos, 2);
        $precioPromedio = $pagando > 0 ? bcdiv($ingreso, (string) $pagando, 2) : null;

        return [
            'ingreso_mensual' => $ingreso,
            'tiendas_pagando' => $pagando,
            'tiendas_en_prueba' => $enPrueba,
            'gastos_mensuales' => $gastos,
            'margen' => $margen,
            // Cuántas tiendas más, al precio promedio de hoy, para dejar de perder.
            'tiendas_para_equilibrio' => bccomp($margen, '0', 2) < 0 && $precioPromedio !== null ? $this->tiendasPara(bcmul($margen, '-1', 2), $precioPromedio) : 0,
            'por_plan' => collect($porPlan)->sortBy(fn (array $f) => [$f['plan']->orden, $f['plan']->id])->values(),
        ];
    }

    /** Gastos mensuales y anuales vigentes hoy, a su peso mensual. Los de una sola vez no se repiten, así que no cuentan. */
    public function gastosRecurrentes(): string
    {
        $hoy = CarbonImmutable::now();

        $total = GastoPlataforma::vigentesEn($hoy)
            ->where('periodicidad', '!=', PeriodicidadGasto::Unica)
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $hoy))
            ->get(['id', 'monto', 'tipo_cambio', 'periodicidad', 'vigente_desde'])
            ->reduce(fn (string $suma, GastoPlataforma $g) => bcadd($suma, $g->pesoEnMes($hoy), 6), '0');

        return Dinero::redondear($total);
    }

    /**
     * Comisión por venta que generaron las tiendas en el mes (informativa: hoy
     * no se cobra). Se recorre tienda por tienda dentro de su ámbito y solo se
     * suman números. Diez minutos en caché.
     */
    public function comisionesDelMes(CarbonInterface $mes): string
    {
        $mes = CarbonImmutable::parse($mes)->startOfMonth();

        return Cache::remember('plataforma:finanzas:comisiones:'.$mes->format('Y-m'), now()->addMinutes(10), function () use ($mes) {
            $total = '0.00';

            Tienda::whereNotIn('slug', DatosDemostracion::slugs())->orderBy('id')->each(function (Tienda $tienda) use ($mes, &$total) {
                $this->contexto->ejecutarEn($tienda, function () use ($mes, &$total) {
                    $suma = Pedido::cobrados()->whereBetween('created_at', [$mes, $mes->endOfMonth()])->sum('comision_plataforma');
                    $total = bcadd($total, (string) ($suma ?: '0'), 2);
                });
            });

            return $total;
        });
    }

    /**
     * Diagnóstico de una oferta sobre un plan, antes de lanzarla.
     *
     * Entradas: precio nuevo o porcentaje de descuento, meses que dura y a
     * quién alcanza ("nuevas": solo tiendas que lleguen; "todas": también las
     * que ya pagan ese plan).
     *
     * Veredicto:
     * - no_conviene: el precio queda en cero dejando de cobrar algo, o para
     *   recuperar lo que se deja de cobrar harían falta más del doble de
     *   tiendas nuevas de las que hoy pagan el plan;
     * - conviene: aun con la oferta, lo que entra cubre los gastos;
     * - condicionado: solo si llegan N tiendas nuevas (el punto de equilibrio).
     *
     * @param  array{precio?: string|null, descuento?: string|null, meses: int, alcance: string}  $datos
     * @return array<string, mixed>
     */
    public function simular(Plan $plan, array $datos): array
    {
        $precioActual = bcadd((string) $plan->precio_mensual, '0', 2);
        $meses = max(1, (int) $datos['meses']);
        $alcanceTodas = ($datos['alcance'] ?? 'nuevas') === 'todas';

        if (($datos['precio'] ?? null) !== null && $datos['precio'] !== '') {
            $precioNuevo = bcadd((string) $datos['precio'], '0', 2);
            $descuento = bccomp($precioActual, '0', 2) > 0
                ? bcdiv(bcmul(bcsub($precioActual, $precioNuevo, 2), '100', 6), $precioActual, 1)
                : '0.0';
        } else {
            $descuento = bcadd((string) ($datos['descuento'] ?? '0'), '0', 1);
            $precioNuevo = Dinero::porcentaje($precioActual, bcsub('100', $descuento, 4));
        }

        if (bccomp($precioNuevo, $precioActual, 2) >= 0) {
            throw new ReglaOferta('El precio de la oferta debe ser menor que el precio actual del plan ('.Dinero::formatear($precioActual).').', 'precio');
        }

        $proyeccion = $this->proyeccion();
        $fila = $proyeccion['por_plan']->first(fn (array $f) => $f['plan']->id === $plan->id);
        $pagandoPlan = $fila['tiendas'] ?? 0;
        $rebajaPorTienda = bcsub($precioActual, $precioNuevo, 2);

        $perdidaMensual = $alcanceTodas ? bcmul($rebajaPorTienda, (string) $pagandoPlan, 2) : '0.00';
        $margenConOferta = bcsub($proyeccion['margen'], $perdidaMensual, 2);
        $hayPrecio = bccomp($precioNuevo, '0', 2) > 0;

        $paraRecuperar = bccomp($perdidaMensual, '0', 2) > 0 && $hayPrecio ? $this->tiendasPara($perdidaMensual, $precioNuevo) : 0;
        $paraEquilibrio = bccomp($margenConOferta, '0', 2) < 0 && $hayPrecio ? $this->tiendasPara(bcmul($margenConOferta, '-1', 2), $precioNuevo) : 0;

        [$veredicto, $titulo, $explicacion] = match (true) {
            ! $hayPrecio && bccomp($perdidaMensual, '0', 2) > 0 => ['no_conviene', 'No conviene',
                'Gratis para todas deja de cobrar '.Dinero::formatear($perdidaMensual).' al mes y ninguna tienda nueva lo compensa mientras dure.'],
            $pagandoPlan > 0 && $paraRecuperar > self::TOPE_TIENDAS_NUEVAS * $pagandoPlan => ['no_conviene', 'No conviene',
                "Para recuperar lo que se deja de cobrar harían falta {$paraRecuperar} tiendas nuevas, más del doble de las {$pagandoPlan} que hoy pagan este plan."],
            bccomp($margenConOferta, '0', 2) >= 0 => ['conviene', 'Conviene',
                $alcanceTodas
                    ? 'Aun cobrando menos, lo que entra cubre los gastos: el margen queda en '.Dinero::formatear($margenConOferta).' al mes.'
                    : 'No toca lo que ya entra: cada tienda nueva suma '.Dinero::formatear($precioNuevo).' al mes durante la oferta y el precio completo después.'],
            $hayPrecio => ['condicionado', "Conviene solo si llegan {$paraEquilibrio} ".($paraEquilibrio === 1 ? 'tienda nueva' : 'tiendas nuevas'),
                'Con la oferta el margen queda en '.Dinero::formatear($margenConOferta)." al mes. Con {$paraEquilibrio} ".($paraEquilibrio === 1 ? 'tienda nueva' : 'tiendas nuevas').' a '.Dinero::formatear($precioNuevo).' se vuelve a cubrir los gastos.'],
            default => ['no_conviene', 'No conviene',
                'Con precio cero las tiendas nuevas no ayudan a cubrir los gastos, que hoy ya superan lo que entra.'],
        };

        return [
            'plan' => $plan,
            'precio_actual' => $precioActual,
            'precio_nuevo' => $precioNuevo,
            'descuento' => $descuento,
            'meses' => $meses,
            'alcance' => $alcanceTodas ? 'todas' : 'nuevas',
            'tiendas_plan' => $pagandoPlan,
            'ingreso_actual' => $proyeccion['ingreso_mensual'],
            'gastos_mensuales' => $proyeccion['gastos_mensuales'],
            'margen_actual' => $proyeccion['margen'],
            'perdida_mensual' => $perdidaMensual,
            'perdida_total' => bcmul($perdidaMensual, (string) $meses, 2),
            'margen_con_oferta' => $margenConOferta,
            'rebaja_por_tienda_nueva' => bcmul($rebajaPorTienda, (string) $meses, 2),
            'tiendas_para_recuperar' => $paraRecuperar,
            'tiendas_para_equilibrio' => $paraEquilibrio,
            'veredicto' => $veredicto,
            'titulo' => $titulo,
            'explicacion' => $explicacion,
        ];
    }

    /** @param  array<string, mixed>  $datos */
    public function registrarCobro(array $datos, AdministradorPlataforma $autor): CobroSuscripcion
    {
        $tienda = Tienda::with('suscripcionVigente')->findOrFail($datos['tienda_id']);
        $suscripcion = $tienda->suscripcionVigente;

        $cobro = new CobroSuscripcion([
            'monto' => $datos['monto'],
            'cobrado_el' => $datos['cobrado_el'],
            'periodo_desde' => $datos['periodo_desde'] ?? null,
            'periodo_hasta' => $datos['periodo_hasta'] ?? null,
            'metodo' => $datos['metodo'],
            'referencia' => $datos['referencia'] ?? null,
            'notas' => $datos['notas'] ?? null,
        ]);
        // El plan se congela desde la suscripción vigente; nunca del formulario.
        $cobro->forceFill([
            'tienda_id' => $tienda->id,
            'suscripcion_id' => $suscripcion?->id,
            'plan_id' => $suscripcion?->plan_id,
            'registrado_por' => $autor->id,
        ]);

        DB::transaction(function () use ($cobro, $tienda) {
            $cobro->save();
            $this->auditoria->registrar(EventoAuditoria::CobroRegistrado, $cobro, [
                'tienda' => $tienda->nombre, 'monto' => $cobro->monto, 'cobrado_el' => $cobro->cobrado_el->toDateString(),
            ]);
        });

        return $cobro;
    }

    public function anularCobro(CobroSuscripcion $cobro, string $motivo, AdministradorPlataforma $autor): void
    {
        if ($cobro->anulado()) {
            return;
        }

        DB::transaction(function () use ($cobro, $motivo, $autor) {
            $cobro->forceFill(['anulado_at' => now(), 'anulado_por' => $autor->id, 'anulado_motivo' => $motivo])->save();
            $this->auditoria->registrar(EventoAuditoria::CobroAnulado, $cobro, ['monto' => $cobro->monto, 'motivo' => $motivo]);
        });
    }

    /** @param  array<string, mixed>  $datos */
    public function registrarGasto(array $datos, AdministradorPlataforma $autor): GastoPlataforma
    {
        $gasto = new GastoPlataforma($this->normalizarGasto($datos));
        $gasto->forceFill(['registrado_por' => $autor->id]);

        DB::transaction(function () use ($gasto) {
            $gasto->save();
            $this->auditoria->registrar(EventoAuditoria::GastoRegistrado, $gasto, $this->resumenGasto($gasto));
        });

        return $gasto;
    }

    /** @param  array<string, mixed>  $datos */
    public function actualizarGasto(GastoPlataforma $gasto, array $datos): void
    {
        $gasto->fill($this->normalizarGasto($datos));
        $cambios = array_keys($gasto->getDirty());

        if ($cambios === []) {
            return;
        }

        DB::transaction(function () use ($gasto, $cambios) {
            $gasto->save();
            $this->auditoria->registrar(EventoAuditoria::GastoActualizado, $gasto, $this->resumenGasto($gasto) + ['campos' => $cambios]);
        });
    }

    public function retirarGasto(GastoPlataforma $gasto): void
    {
        DB::transaction(function () use ($gasto) {
            $gasto->delete();
            $this->auditoria->registrar(EventoAuditoria::GastoRetirado, $gasto, $this->resumenGasto($gasto));
        });
    }

    /** En quetzales el tipo de cambio siempre es 1, venga lo que venga. */
    private function normalizarGasto(array $datos): array
    {
        $datos['tipo_cambio'] = $datos['moneda'] === 'USD' ? $datos['tipo_cambio'] : '1';

        return $datos;
    }

    private function resumenGasto(GastoPlataforma $gasto): array
    {
        return [
            'concepto' => $gasto->concepto,
            'monto' => $gasto->monto,
            'moneda' => $gasto->moneda,
            'tipo_cambio' => $gasto->tipo_cambio,
            'periodicidad' => $gasto->periodicidad->value,
        ];
    }

    /** Cuántas tiendas a ese precio cubren el monto, redondeando hacia arriba. Todo en centavos enteros. */
    private function tiendasPara(string $monto, string $precio): int
    {
        $centavos = (int) bcmul($monto, '100', 0);
        $precioCentavos = (int) bcmul($precio, '100', 0);

        return $precioCentavos > 0 ? intdiv($centavos + $precioCentavos - 1, $precioCentavos) : 0;
    }
}
