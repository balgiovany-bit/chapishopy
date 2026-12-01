<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

/**
 * Secciones de la página de inicio que manda el editor (al guardar y para la
 * vista previa), como JSON. Aquí solo se comprueba la forma: el contenido de
 * cada sección lo normaliza NormalizadorBloques contra el esquema, que es la
 * única lista de lo que se admite.
 */
class GuardarPaginaInicioRequest extends Solicitud
{
    /** Treinta secciones con sus textos al máximo caben de sobra. */
    private const LARGO_MAXIMO = 400_000;

    public function rules(): array
    {
        return [
            'bloques' => ['required', 'string', 'max:'.self::LARGO_MAXIMO, 'json'],
        ];
    }

    /** @return list<mixed> */
    public function bloques(): array
    {
        $datos = json_decode((string) $this->validated('bloques'), true);

        return is_array($datos) ? array_values($datos) : [];
    }

    public function attributes(): array
    {
        return ['bloques' => 'las secciones'];
    }
}
