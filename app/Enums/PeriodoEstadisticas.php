<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/** Periodos que el comercio puede consultar en «Estadísticas». */
enum PeriodoEstadisticas: string
{
    case SieteDias = '7-dias';
    case TreintaDias = '30-dias';
    case EsteMes = 'este-mes';
    case MesAnterior = 'mes-anterior';
    case EsteAnio = 'este-anio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SieteDias => 'Últimos 7 días',
            self::TreintaDias => 'Últimos 30 días',
            self::EsteMes => 'Este mes',
            self::MesAnterior => 'Mes anterior',
            self::EsteAnio => 'Este año',
        };
    }

    /**
     * Inicio y fin del periodo en la hora de Guatemala (fin exclusivo). Quien
     * consulta la base los pasa a UTC.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function rango(CarbonImmutable $ahora): array
    {
        $hoy = $ahora->startOfDay();

        return match ($this) {
            self::SieteDias => [$hoy->subDays(6), $hoy->addDay()],
            self::TreintaDias => [$hoy->subDays(29), $hoy->addDay()],
            self::EsteMes => [$hoy->startOfMonth(), $hoy->addDay()],
            self::MesAnterior => [$hoy->startOfMonth()->subMonthNoOverflow(), $hoy->startOfMonth()],
            self::EsteAnio => [$hoy->startOfYear(), $hoy->addDay()],
        };
    }

    /** La gráfica va por día, salvo el año, que va por mes. */
    public function porMes(): bool
    {
        return $this === self::EsteAnio;
    }
}
