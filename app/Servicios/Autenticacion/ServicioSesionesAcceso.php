<?php

namespace App\Servicios\Autenticacion;

use App\Enums\MotivoCierreSesion;
use App\Models\AdministradorPlataforma;
use App\Models\SesionAcceso;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Historial de inicios de sesión y cierre a distancia (tabla sesiones_acceso).
 *
 * Al iniciar sesión se crea un registro y la sesión guarda su id en
 * «sesion_acceso.{guard}». El middleware sesion.acceso lo revisa en cada
 * petición: si alguien lo marcó cerrado desde otro dispositivo, saca a esa
 * sesión. Todo se busca por la relación del usuario: nadie toca las de otro.
 */
class ServicioSesionesAcceso
{
    /** Minutos entre dos actualizaciones de «última actividad»: no se escribe en cada petición. */
    private const MINUTOS_ACTIVIDAD = 5;

    public static function llave(string $guard): string
    {
        return 'sesion_acceso.'.$guard;
    }

    public function registrar(string $guard, User|AdministradorPlataforma $usuario, Request $request): SesionAcceso
    {
        $sesion = $usuario->sesionesAcceso()->create([
            'guard' => $guard,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'iniciada_at' => now(),
            'ultima_actividad_at' => now(),
        ]);

        $request->session()->put(self::llave($guard), $sesion->id);

        return $sesion;
    }

    /**
     * ¿Sigue valiendo la sesión de esta petición? Sin registro (una sesión
     * anterior a esta función, o la de soporte) no hay nada que revisar.
     */
    public function sigueAbierta(string $guard, User|AdministradorPlataforma $usuario, Request $request): bool
    {
        $id = $request->session()->get(self::llave($guard));
        if ($id === null) {
            return true;
        }

        $sesion = $usuario->sesionesAcceso()->find($id);
        if ($sesion === null || $sesion->cerrada_at !== null) {
            return false;
        }

        if ($sesion->ultima_actividad_at->lt(now()->subMinutes(self::MINUTOS_ACTIVIDAD))) {
            $sesion->forceFill(['ultima_actividad_at' => now()])->save();
        }

        return true;
    }

    /** Al salir con «Cerrar sesión». */
    public function cerrarActual(string $guard, User|AdministradorPlataforma $usuario, Request $request): void
    {
        $id = $request->session()->get(self::llave($guard));
        if ($id !== null) {
            $usuario->sesionesAcceso()->whereKey($id)->whereNull('cerrada_at')
                ->update(['cerrada_at' => now(), 'motivo_cierre' => MotivoCierreSesion::Salida->value]);
        }
    }

    /** Cierra una de sus otras sesiones. La actual no: para esa está «Cerrar sesión». */
    public function cerrar(string $guard, User|AdministradorPlataforma $usuario, int $id, Request $request): bool
    {
        if ($id === (int) $request->session()->get(self::llave($guard))) {
            return false;
        }

        $sesion = $usuario->sesionesAcceso()->findOrFail($id);
        if ($sesion->cerrada_at !== null) {
            return false;
        }

        $sesion->forceFill(['cerrada_at' => now(), 'motivo_cierre' => MotivoCierreSesion::CerradaADistancia])->save();

        return true;
    }

    /** Cierra todas menos la de esta petición; devuelve cuántas cerró. */
    public function cerrarLasDemas(string $guard, User|AdministradorPlataforma $usuario, Request $request, MotivoCierreSesion $motivo = MotivoCierreSesion::CerradaADistancia): int
    {
        return $usuario->sesionesAcceso()
            ->whereNull('cerrada_at')
            ->when($request->hasSession() && $request->session()->get(self::llave($guard)) !== null,
                fn ($consulta) => $consulta->whereKeyNot($request->session()->get(self::llave($guard))))
            ->update(['cerrada_at' => now(), 'motivo_cierre' => $motivo->value]);
    }

    /** Las últimas, para la pantalla de Seguridad. */
    public function recientes(User|AdministradorPlataforma $usuario): Collection
    {
        return $usuario->sesionesAcceso()->latest('iniciada_at')->latest('id')->limit(15)
            ->get(['id', 'ip', 'user_agent', 'iniciada_at', 'ultima_actividad_at', 'cerrada_at', 'motivo_cierre']);
    }
}
