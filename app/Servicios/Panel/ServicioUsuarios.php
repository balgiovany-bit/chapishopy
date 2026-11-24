<?php

namespace App\Servicios\Panel;

use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Excepciones\LimitePlanExcedido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Cuentas de los empleados de una tienda. */
class ServicioUsuarios
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    /**
     * @param  array{nombre: string, email: string, rol: string}  $datos
     *
     * @throws LimitePlanExcedido
     */
    public function crear(Tienda $tienda, array $datos): User
    {
        $usuario = DB::transaction(function () use ($tienda, $datos) {
            // Se bloquea la fila de la tienda para que dos altas simultáneas no
            // pasen las dos el límite del plan.
            $bloqueada = Tienda::whereKey($tienda->id)->lockForUpdate()->with('suscripcionVigente.plan')->firstOrFail();
            $limite = $bloqueada->suscripcionVigente?->plan?->limite_usuarios;

            if ($limite !== null && $bloqueada->usuarios()->where('activo', true)->count() >= $limite) {
                throw new LimitePlanExcedido("Su plan permite {$limite} usuarios activos. Desactive uno o cambie de plan.");
            }

            $usuario = new User([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => Str::password(40),
            ]);
            $usuario->rol = RolUsuario::from($datos['rol']);
            $usuario->tienda()->associate($bloqueada);
            $usuario->save();

            $this->auditoria->registrar(EventoAuditoria::UsuarioCreado, $usuario, ['rol' => $usuario->rol], tiendaId: $tienda->id);

            return $usuario;
        });

        $token = Password::broker('users')->createToken($usuario);
        $usuario->notify(new EnlaceDefinirContrasena($token, esInvitacion: true));

        return $usuario;
    }

    /**
     * @param  array{nombre: string, rol: string, activo: bool}  $datos
     *
     * @throws LimitePlanExcedido
     */
    public function actualizar(User $usuario, array $datos): void
    {
        DB::transaction(function () use ($usuario, $datos) {
            $reactivando = ! $usuario->activo && $datos['activo'];

            if ($reactivando) {
                $tienda = Tienda::whereKey($usuario->tienda_id)->lockForUpdate()->with('suscripcionVigente.plan')->firstOrFail();
                $limite = $tienda->suscripcionVigente?->plan?->limite_usuarios;

                if ($limite !== null && $tienda->usuarios()->where('activo', true)->count() >= $limite) {
                    throw new LimitePlanExcedido("Su plan permite {$limite} usuarios activos.");
                }
            }

            $usuario->nombre = $datos['nombre'];
            $usuario->rol = RolUsuario::from($datos['rol']);
            $usuario->activo = $datos['activo'];
            $cambios = array_keys($usuario->getDirty());

            if ($cambios === []) {
                return;
            }

            $usuario->save();

            $this->auditoria->registrar(EventoAuditoria::UsuarioActualizado, $usuario, ['campos' => $cambios], tiendaId: $usuario->tienda_id);
        });
    }
}
