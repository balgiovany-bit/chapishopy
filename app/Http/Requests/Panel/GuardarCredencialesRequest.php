<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;
use Illuminate\Validation\Rule;

/**
 * Credenciales de pasarela. Solo el dueño. No acepta tienda_id ni token: los
 * genera el servidor. La verificación contra la pasarela la hace el servicio.
 */
class GuardarCredencialesRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return [
            'proveedor' => ['required', 'string', Rule::in(app(ProveedoresPasarela::class)->disponibles())],
            'llave_publica' => ['nullable', 'string', 'max:255'],
            'llave_secreta' => ['required', 'string', 'min:8', 'max:255'],
            'secreto_webhook' => ['nullable', 'string', 'min:16', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'proveedor' => 'la pasarela',
            'llave_publica' => 'la llave pública',
            'llave_secreta' => 'la llave secreta',
            'secreto_webhook' => 'el secreto del webhook',
        ];
    }
}
