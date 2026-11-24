<?php

namespace App\Servicios\Auditoria;

use App\Enums\EventoAuditoria;
use App\Models\AdministradorPlataforma;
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
 * Único punto de escritura de la bitácora.
 *
 * Nunca guarda contraseñas, tokens, secretos, firmas ni datos de tarjeta: las
 * llaves sospechosas se eliminan de $datos antes de guardar, a cualquier nivel.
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
        ?Model $sujeto = null,
        array $datos = [],
        ?int $tiendaId = null,
        ?Authenticatable $actor = null,
        ?string $guard = null,
    ): RegistroAuditoria {
        [$actor, $guard] = $this->resolverActor($actor, $guard);
        $impersonacion = $this->contextoImpersonacion->activa();

        $registro = new RegistroAuditoria([
            'evento' => $evento,
            'guard' => $guard,
            'actor_id' => $actor?->getAuthIdentifier(),
            'sujeto_tipo' => $sujeto ? $sujeto::class : null,
            'sujeto_id' => $sujeto?->getKey(),
            'datos' => $this->sanear($datos) ?: null,
            'ip' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
        ]);

        $registro->tienda_id = $tiendaId
            ?? $this->contextoTienda->id()
            ?? $impersonacion?->tienda_id
            ?? ($actor instanceof User ? $actor->tienda_id : null);

        $registro->impersonacion_id = $impersonacion?->id;
        $registro->administrador_plataforma_id = $actor instanceof AdministradorPlataforma
            ? $actor->getKey()
            : $impersonacion?->administrador_plataforma_id;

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
        $usuario = Auth::guard($guard)->user();

        return $usuario ? [$usuario, $guard] : [null, null];
    }

    private function guardDe(Authenticatable $actor): ?string
    {
        return match (true) {
            $actor instanceof User => 'web',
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
