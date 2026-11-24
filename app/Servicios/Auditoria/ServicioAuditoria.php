<?php

namespace App\Servicios\Auditoria;

use App\Enums\EventoAuditoria;
use App\Models\AdministradorPlataforma;
use App\Models\Cliente;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Multitienda\ContextoImpersonacion;
use App\Multitienda\ContextoTienda;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Único punto de escritura de la tabla auditoria.
 *
 * Nunca guarda contraseñas, tokens, secretos, firmas ni datos de tarjeta: las
 * llaves sospechosas se eliminan de $datos antes de guardar, a cualquier nivel.
 * administrador_real_id se llena solo cuando la acción ocurre bajo impersonación.
 */
class ServicioAuditoria
{
    private const PATRON_LLAVES_PROHIBIDAS = '/pass|contrasena|token|secret|secreto|firma|signature|codigo|code|tarjeta|card|cvv|cvc|llave|key|authorization|cookie/i';

    public function __construct(
        private readonly Request $request,
        private readonly ContextoTienda $contextoTienda,
        private readonly ContextoImpersonacion $contextoImpersonacion,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrar(
        EventoAuditoria $evento,
        ?Model $recurso = null,
        array $datos = [],
        ?int $tiendaId = null,
        ?Authenticatable $actor = null,
        ?string $guard = null,
    ): RegistroAuditoria {
        [$actor, $guard] = $this->resolverActor($actor, $guard);
        $impersonacion = $this->contextoImpersonacion->activa();

        $registro = new RegistroAuditoria([
            'evento' => $evento,
            'actor_tipo' => $guard,
            'actor_id' => $actor?->getAuthIdentifier(),
            'recurso_tipo' => $recurso ? $recurso::class : null,
            'recurso_id' => $recurso?->getKey(),
            'datos' => $this->sanear($datos) ?: null,
            'ip' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
        ]);

        $registro->tienda_id = $tiendaId
            ?? $this->contextoTienda->id()
            ?? $impersonacion?->tienda_id
            ?? ($actor instanceof User ? $actor->tienda_id : null);

        if ($impersonacion !== null) {
            $registro->impersonacion_id = $impersonacion->id;
            $registro->administrador_real_id = $impersonacion->administrador_id;
        }

        $registro->save();

        return $registro;
    }

    /**
     * @return array{0: ?Authenticatable, 1: ?string}
     */
    private function resolverActor(?Authenticatable $actor, ?string $guard): array
    {
        if ($actor !== null) {
            return [$actor, $guard ?? $this->guardDe($actor)];
        }

        $guard ??= Auth::getDefaultDriver();

        // Tareas programadas y procesos sin sesión: "sistema" no es un guard.
        if (! array_key_exists($guard, config('auth.guards'))) {
            return [null, $guard];
        }

        $usuario = Auth::guard($guard)->user();

        return $usuario ? [$usuario, $guard] : [null, $guard];
    }

    private function guardDe(Authenticatable $actor): ?string
    {
        return match (true) {
            $actor instanceof User => 'web',
            $actor instanceof Cliente => 'cliente',
            $actor instanceof AdministradorPlataforma => 'plataforma',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function sanear(array $datos): array
    {
        $limpio = [];

        foreach ($datos as $llave => $valor) {
            if (is_string($llave) && preg_match(self::PATRON_LLAVES_PROHIBIDAS, $llave)) {
                continue;
            }

            $limpio[$llave] = match (true) {
                is_array($valor) => $this->sanear($valor),
                $valor instanceof \BackedEnum => $valor->value,
                is_string($valor) => Str::limit($valor, 500),
                is_scalar($valor), $valor === null => $valor,
                default => (string) json_encode($valor),
            };
        }

        return $limpio;
    }
}
