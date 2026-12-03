<?php

namespace App\Servicios\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Equipo de la plataforma. Reglas:
 * - Siempre queda al menos un superadministrador activo.
 * - Nadie se desactiva a sí mismo.
 * - Una contraseña definida por otro obliga a configurar de nuevo el doble
 *   factor: quien la recibe es el único que debe tener su segundo factor.
 * Las comprobaciones de "el último superadministrador" bloquean las filas de
 * superadministradores, para que dos cambios simultáneos no dejen cero.
 */
class ServicioEquipoPlataforma
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    /** @param  array{nombre: string, email: string, rol: string, password: string}  $datos */
    public function crear(array $datos): AdministradorPlataforma
    {
        $miembro = new AdministradorPlataforma([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => $datos['password'],
        ]);
        $miembro->forceFill(['rol' => RolPlataforma::from($datos['rol']), 'activo' => true])->save();

        $this->auditoria->registrar(EventoAuditoria::UsuarioCreado, $miembro, ['area' => 'plataforma', 'rol' => $miembro->rol->value]);

        return $miembro;
    }

    /** @param  array{nombre: string, rol: string}  $datos */
    public function actualizar(AdministradorPlataforma $miembro, array $datos, AdministradorPlataforma $quien): void
    {
        $rol = RolPlataforma::from($datos['rol']);

        // Nadie cambia su propio rol (decisión del usuario, 02/12/2026): se lo asigna otro superadministrador.
        if ($miembro->is($quien) && $rol !== $miembro->rol) {
            throw ValidationException::withMessages(['rol' => 'No puede cambiar su propio rol. Pídaselo a otro superadministrador.']);
        }

        DB::transaction(function () use ($miembro, $datos, $rol) {
            if ($miembro->rol === RolPlataforma::Superadministrador && $rol !== RolPlataforma::Superadministrador) {
                $this->exigirOtroSuperadministrador($miembro, 'rol', 'Debe quedar al menos otro superadministrador activo.');
            }

            $miembro->forceFill(['nombre' => $datos['nombre'], 'rol' => $rol]);
            $cambios = array_keys($miembro->getDirty());
            $miembro->save();

            if ($cambios !== []) {
                $this->auditoria->registrar(EventoAuditoria::UsuarioActualizado, $miembro, ['area' => 'plataforma', 'campos' => $cambios, 'rol' => $rol->value]);
            }
        });
    }

    public function cambiarEstado(AdministradorPlataforma $miembro, bool $activo, AdministradorPlataforma $quien): void
    {
        if (! $activo && $miembro->is($quien)) {
            throw ValidationException::withMessages(['activo' => 'No puede desactivar su propia cuenta.']);
        }

        DB::transaction(function () use ($miembro, $activo) {
            if (! $activo && $miembro->rol === RolPlataforma::Superadministrador) {
                $this->exigirOtroSuperadministrador($miembro, 'activo', 'Debe quedar al menos otro superadministrador activo.');
            }

            $miembro->forceFill(['activo' => $activo])->save();
            $this->auditoria->registrar(EventoAuditoria::UsuarioActualizado, $miembro, ['area' => 'plataforma', 'activo' => $activo]);
        });
    }

    public function restablecerContrasena(AdministradorPlataforma $miembro, string $password): void
    {
        $miembro->forceFill([
            'password' => $password,
            'dos_factores_secreto' => null,
            'dos_factores_codigos_recuperacion' => null,
            'dos_factores_confirmado_at' => null,
            'dos_factores_ultimo_paso' => null,
        ])->save();

        $this->auditoria->registrar(EventoAuditoria::ContrasenaRestablecida, $miembro, ['area' => 'plataforma', 'dos_factores_reiniciado' => true]);
    }

    /** @throws ValidationException */
    private function exigirOtroSuperadministrador(AdministradorPlataforma $miembro, string $campo, string $mensaje): void
    {
        $otros = AdministradorPlataforma::where('rol', RolPlataforma::Superadministrador)
            ->where('activo', true)
            ->whereKeyNot($miembro->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->count();

        if ($otros === 0) {
            throw ValidationException::withMessages([$campo => $mensaje]);
        }
    }
}
