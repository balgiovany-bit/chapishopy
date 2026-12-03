<?php

namespace App\Models;

use App\Enums\MotivoCierreSesion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * Un inicio de sesión del panel (guard web) o de la plataforma. No lleva
 * ámbito de tienda, igual que Notificacion: pertenece a su usuario y solo se
 * consulta por la relación de ese usuario (User::sesionesAcceso,
 * AdministradorPlataforma::sesionesAcceso), filtrada por guard.
 */
class SesionAcceso extends Model
{
    use Prunable;

    protected $table = 'sesiones_acceso';

    protected $fillable = ['guard', 'usuario_id', 'ip', 'user_agent', 'iniciada_at', 'ultima_actividad_at'];

    protected function casts(): array
    {
        return [
            'iniciada_at' => 'datetime',
            'ultima_actividad_at' => 'datetime',
            'cerrada_at' => 'datetime',
            'motivo_cierre' => MotivoCierreSesion::class,
        ];
    }

    /** El historial se conserva 90 días (model:prune en routes/console.php). */
    public function prunable(): Builder
    {
        return static::where('iniciada_at', '<', now()->subDays(90));
    }

    /** Abierta: no se cerró y no pasó el tiempo de vida de la sesión sin actividad. */
    public function estaAbierta(): bool
    {
        return $this->cerrada_at === null
            && $this->ultima_actividad_at->gt(now()->subMinutes((int) config('session.lifetime')));
    }

    /** «Chrome en Windows»: navegador y sistema leídos del user agent guardado. */
    public function dispositivo(): string
    {
        $agente = (string) $this->user_agent;

        $navegador = match (true) {
            str_contains($agente, 'Edg/') => 'Edge',
            str_contains($agente, 'OPR/') || str_contains($agente, 'Opera') => 'Opera',
            str_contains($agente, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agente, 'Firefox/') => 'Firefox',
            str_contains($agente, 'Chrome/') || str_contains($agente, 'CriOS/') => 'Chrome',
            str_contains($agente, 'Safari/') => 'Safari',
            default => 'Navegador desconocido',
        };

        $sistema = match (true) {
            str_contains($agente, 'iPhone') => 'iPhone',
            str_contains($agente, 'iPad') => 'iPad',
            str_contains($agente, 'Android') => 'Android',
            str_contains($agente, 'Windows') => 'Windows',
            str_contains($agente, 'Mac OS X') || str_contains($agente, 'Macintosh') => 'Mac',
            str_contains($agente, 'Linux') => 'Linux',
            default => null,
        };

        return $sistema === null ? $navegador : "{$navegador} en {$sistema}";
    }

    public function esTelefono(): bool
    {
        return (bool) preg_match('/iPhone|Android.+Mobile|Mobile Safari/', (string) $this->user_agent);
    }
}
