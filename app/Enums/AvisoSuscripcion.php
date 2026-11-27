<?php

namespace App\Enums;

use App\Models\Suscripcion;
use Carbon\CarbonInterface;

/**
 * Avisos de suscripción al dueño, en orden. Solo avanzan: si ya se envió uno,
 * nunca se manda uno anterior.
 */
enum AvisoSuscripcion: string
{
    case SieteDias = '7_dias';
    case UnDia = '1_dia';
    case Vencida = 'vencida';
    case Suspendida = 'suspendida';

    /** El aviso que corresponde ahora, o null si todavía no toca ninguno. */
    public static function correspondiente(Suscripcion $suscripcion, CarbonInterface $ahora): ?self
    {
        $fin = $suscripcion->finVigencia();

        if ($fin === null || $suscripcion->estado === EstadoSuscripcion::Cancelada) {
            return null;
        }

        return match (true) {
            $fin->copy()->addDays((int) config('plataforma.dias_gracia'))->lessThanOrEqualTo($ahora) => self::Suspendida,
            $fin->lessThanOrEqualTo($ahora) => self::Vencida,
            $fin->lessThanOrEqualTo($ahora->copy()->addDay()) => self::UnDia,
            $fin->lessThanOrEqualTo($ahora->copy()->addDays(7)) => self::SieteDias,
            default => null,
        };
    }

    /** @return list<string> los avisos anteriores a este: los únicos que puede reemplazar */
    public function anteriores(): array
    {
        $todos = array_map(fn (self $aviso) => $aviso->value, self::cases());

        return array_slice($todos, 0, (int) array_search($this->value, $todos, true));
    }

    public function asunto(): string
    {
        return match ($this) {
            self::SieteDias => 'Su plan vence en una semana',
            self::UnDia => 'Su plan vence mañana',
            self::Vencida => 'Su plan venció: está en periodo de gracia',
            self::Suspendida => 'Su tienda quedó en solo lectura',
        };
    }
}
