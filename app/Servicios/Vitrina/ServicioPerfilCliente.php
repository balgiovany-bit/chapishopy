<?php

namespace App\Servicios\Vitrina;

use App\Enums\EventoAuditoria;
use App\Models\AvisoExistencia;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Favorito;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Perfil del comprador con sesión: datos personales, direcciones guardadas y
 * contraseña. Toda dirección se busca a través del cliente
 * ($cliente->direcciones()), así que la de otro comprador o de otra tienda no
 * existe para él: 404.
 *
 * Las direcciones guardadas se borran de verdad: son una comodidad del
 * comprador, y cada pedido ya guarda su propia copia de la dirección de entrega.
 */
class ServicioPerfilCliente
{
    public const MAXIMO_DIRECCIONES = 5;

    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    /** @param  array{nombre: string, telefono: ?string, nit: ?string}  $datos */
    public function actualizarDatos(Cliente $cliente, array $datos): void
    {
        $cliente->forceFill([
            'nombre' => $datos['nombre'],
            'telefono' => $datos['telefono'],
            'nit' => $datos['nit'],
        ])->save();
    }

    /** @throws ValidationException si ya tiene el máximo de direcciones */
    public function agregarDireccion(Cliente $cliente, array $datos): DireccionCliente
    {
        return DB::transaction(function () use ($cliente, $datos) {
            // El bloqueo del cliente serializa sus altas: dos envíos a la vez no pasan del máximo.
            Cliente::whereKey($cliente->id)->lockForUpdate()->first(['id', 'tienda_id']);
            $cantidad = $cliente->direcciones()->count();

            if ($cantidad >= self::MAXIMO_DIRECCIONES) {
                throw ValidationException::withMessages(['direccion' => 'Puede guardar hasta '.self::MAXIMO_DIRECCIONES.' direcciones. Borre una para agregar otra.']);
            }

            $principal = $cantidad === 0 || $datos['es_principal'];
            if ($principal) {
                $cliente->direcciones()->update(['es_principal' => false]);
            }

            return $cliente->direcciones()->create(['es_principal' => $principal] + $this->campos($datos));
        });
    }

    public function actualizarDireccion(Cliente $cliente, int $id, array $datos): void
    {
        DB::transaction(function () use ($cliente, $id, $datos) {
            $direccion = $cliente->direcciones()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($datos['es_principal'] && ! $direccion->es_principal) {
                $cliente->direcciones()->whereKeyNot($direccion->id)->update(['es_principal' => false]);
                $direccion->es_principal = true;
            }

            $direccion->fill($this->campos($datos))->save();
        });
    }

    public function eliminarDireccion(Cliente $cliente, int $id): void
    {
        DB::transaction(function () use ($cliente, $id) {
            $direccion = $cliente->direcciones()->whereKey($id)->lockForUpdate()->firstOrFail();
            $eraPrincipal = $direccion->es_principal;
            $direccion->delete();

            // Siempre hay una principal mientras quede alguna.
            if ($eraPrincipal) {
                $cliente->direcciones()->orderBy('id')->first()?->forceFill(['es_principal' => true])->save();
            }
        });
    }

    public function principal(Cliente $cliente): ?DireccionCliente
    {
        return $cliente->direcciones()
            ->orderByDesc('es_principal')
            ->orderBy('id')
            ->first(['id', 'tienda_id', 'cliente_id', 'nombre_contacto', 'telefono', 'departamento_id', 'municipio_id', 'direccion', 'referencia', 'latitud', 'longitud', 'es_principal']);
    }

    /** @throws ValidationException si la contraseña actual no es correcta */
    public function cambiarContrasena(Cliente $cliente, string $actual, string $nueva, Request $request): void
    {
        if (! Hash::check($actual, $cliente->password)) {
            throw ValidationException::withMessages(['password_actual' => 'La contraseña actual no es correcta.']);
        }

        $cliente->forceFill(['password' => $nueva])->save();
        $this->auditoria->registrar(EventoAuditoria::ContrasenaCambiada, $cliente, actor: $cliente, guard: 'cliente');

        // Rotación de sesión al cambiar la contraseña.
        $request->session()->regenerate();
    }

    /**
     * «Cerrar mi cuenta» (hueco 8 del flujo, opción a del 05/12/2026): se
     * borran nombre, correo, teléfono, NIT, direcciones y Google, y la cuenta
     * queda con borrado lógico. Pedidos y facturas no se tocan: son documentos
     * fiscales y la tienda los necesita. El correo queda en .invalid, que el
     * correo nunca envía (OmitirDominiosReservados), así que el mismo correo
     * puede volver a registrarse. Confirma escribiendo su correo.
     *
     * @throws ValidationException si la confirmación no es su correo
     */
    public function cerrarCuenta(Cliente $cliente, string $confirmacion): void
    {
        if (! hash_equals(mb_strtolower($cliente->email), $confirmacion)) {
            throw ValidationException::withMessages(['confirmacion' => 'Escriba el correo de su cuenta para confirmar.']);
        }

        DB::transaction(function () use ($cliente) {
            $bloqueado = Cliente::whereKey($cliente->id)->lockForUpdate()->firstOrFail();
            $bloqueado->direcciones()->delete();
            // Sus favoritos y sus «Avísame cuando haya» también son datos suyos.
            Favorito::where('cliente_id', $bloqueado->id)->delete();
            AvisoExistencia::where('cliente_id', $bloqueado->id)->delete();
            $bloqueado->forceFill([
                'nombre' => 'Cuenta cerrada',
                'email' => 'cerrada-'.$bloqueado->id.'@cuenta-cerrada.invalid',
                'password' => Str::password(40),
                'telefono' => null,
                'nit' => null,
                'google_id' => null,
                'acepta_marketing' => false,
                'email_verified_at' => null,
                'remember_token' => null,
            ])->save();
            $bloqueado->delete();

            // Sin datos personales: el id basta para saber de quién fue.
            $this->auditoria->registrar(EventoAuditoria::CuentaClienteCerrada, $bloqueado, actor: $bloqueado, guard: 'cliente');
        });
    }

    /** @return array<string, mixed> */
    private function campos(array $datos): array
    {
        return [
            'nombre_contacto' => $datos['nombre_contacto'],
            'telefono' => $datos['telefono'],
            'departamento_id' => $datos['departamento_id'],
            'municipio_id' => $datos['municipio_id'],
            'direccion' => $datos['direccion'],
            'referencia' => $datos['referencia'] ?? null,
            'latitud' => $datos['latitud'] ?? null,
            'longitud' => $datos['longitud'] ?? null,
        ];
    }
}
