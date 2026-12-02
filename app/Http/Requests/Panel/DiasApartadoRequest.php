<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pedidos\ServicioApartados;

/** Cuántos días dura un apartado en esta tienda. */
class DiasApartadoRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return ['dias' => ['required', 'integer', 'min:1', 'max:'.ServicioApartados::DIAS_MAXIMOS]];
    }

    public function attributes(): array
    {
        return ['dias' => 'los días'];
    }
}
