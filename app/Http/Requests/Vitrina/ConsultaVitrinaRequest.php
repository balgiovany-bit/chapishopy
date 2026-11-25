<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

/**
 * Parámetros de lectura de la vitrina: la página del listado y el texto de
 * búsqueda. Son enlaces que cualquiera puede escribir a mano, así que un valor
 * raro se normaliza (página 1, texto recortado a 100 caracteres) en lugar de
 * devolver un error.
 */
class ConsultaVitrinaRequest extends Solicitud
{
    private const LARGO_MAXIMO_BUSQUEDA = 100;

    private const PAGINA_MAXIMA = 10000;

    protected function prepareForValidation(): void
    {
        $pagina = filter_var($this->query('pagina'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::PAGINA_MAXIMA]]);
        $consulta = $this->query('q');

        $this->merge([
            'pagina' => $pagina === false ? 1 : $pagina,
            'q' => is_string($consulta) ? mb_substr(trim($consulta), 0, self::LARGO_MAXIMO_BUSQUEDA) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'pagina' => ['required', 'integer', 'min:1', 'max:'.self::PAGINA_MAXIMA],
            'q' => ['nullable', 'string', 'max:'.self::LARGO_MAXIMO_BUSQUEDA],
        ];
    }

    public function pagina(): int
    {
        return (int) $this->validated('pagina');
    }

    public function consulta(): string
    {
        return (string) $this->validated('q');
    }
}
