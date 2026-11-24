<?php

namespace App\Servicios\Panel;

use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Cuentas del equipo de una tienda. */
class ServicioUsuarios
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioLimitesPlan $limites,
    ) {}

    /**
     * @param  array{nombre: string, email: string, rol: string}  $datos
     *
     * @throws LimitePlanExcedido
     */
    public function crear(Tienda $tienda, User $invitadoPor, array $datos): User
    {
        $usuario = DB::transaction(function () use ($tienda, $invitadoPor, $datos) {
            $bloqueada = Tienda::whereKey($tienda->id)->lockForUpdate()->with('suscripcionVigente.plan')->firstOrFail();
            $this->limites->verificarEmpleadoAdicional($bloqueada);

            $usuario = new User([
                'name' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => Str::password(40),
            ]);
            $usuario->rol = RolUsuario::from($datos['rol']);
            $usuario->tienda()->associate($bloqueada);
            $usuario->invitadoPor()->associate($invitadoPor);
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
            if (! $usuario->activo && $datos['activo']) {
                $bloqueada = Tienda::whereKey($usuario->tienda_id)->lockForUpdate()->with('suscripcionVigente.plan')->firstOrFail();
                $this->limites->verificarEmpleadoAdicional($bloqueada);
            }

            $usuario->name = $datos['nombre'];
            $usuario->rol = RolUsuario::from($datos['rol']);
            $usuario->activo = (bool) $datos['activo'];
            $cambios = array_keys($usuario->getDirty());

            if ($cambios === []) {
                return;
            }

            $usuario->save();

            $this->auditoria->registrar(EventoAuditoria::UsuarioActualizado, $usuario, ['campos' => $cambios], tiendaId: $usuario->tienda_id);
        });
    }
}
