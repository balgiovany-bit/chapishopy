<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\ValidaSlugTienda;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;

/**
 * Enlace propio de la tienda (planes de pago). Solo trae el slug: la tienda es
 * la del contexto, y el plan lo revisa el servicio.
 */
class CambiarEnlaceTiendaRequest extends Solicitud
{
    use ValidaSlugTienda;

    protected array $camposEnMinusculas = ['slug'];

    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return ['slug' => $this->reglasSlug(app(ContextoTienda::class)->tienda()->id)];
    }

    public function messages(): array
    {
        return $this->mensajesSlug();
    }

    public function attributes(): array
    {
        return ['slug' => 'el enlace'];
    }
}
