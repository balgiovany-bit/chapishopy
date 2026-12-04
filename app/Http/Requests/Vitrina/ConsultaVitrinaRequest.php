<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use App\Servicios\Vitrina\CatalogoVitrina;
use Illuminate\Validation\Rule;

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

    /** Filtros por dato de producto (f[campo]=valor): cuántos a la vez y qué tan largo cada valor. */
    private const FILTROS_MAXIMOS = 10;

    private const LARGO_MAXIMO_FILTRO = 255;

    protected function prepareForValidation(): void
    {
        $pagina = filter_var($this->query('pagina'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::PAGINA_MAXIMA]]);
        $consulta = $this->query('q');

        $orden = $this->query('orden');

        $this->merge([
            'pagina' => $pagina === false ? 1 : $pagina,
            'q' => is_string($consulta) ? mb_substr(trim($consulta), 0, self::LARGO_MAXIMO_BUSQUEDA) : null,
            'orden' => is_string($orden) && array_key_exists($orden, CatalogoVitrina::ORDENES) ? $orden : array_key_first(CatalogoVitrina::ORDENES),
            'ofertas' => $this->query('ofertas') === '1',
            'f' => $this->filtrosDeLaDireccion(),
        ]);
    }

    /**
     * f[campo]=valor: solo llaves numéricas y valores de texto cortos. Lo
     * demás se descarta sin error; el catálogo compara después cada valor con
     * los que existen en la tienda.
     *
     * @return array<int, string>
     */
    private function filtrosDeLaDireccion(): array
    {
        $entrada = $this->query('f');
        if (! is_array($entrada)) {
            return [];
        }

        $filtros = [];
        foreach ($entrada as $campo => $valor) {
            $id = filter_var($campo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false && is_string($valor) && ($valor = trim($valor)) !== '' && mb_strlen($valor) <= self::LARGO_MAXIMO_FILTRO) {
                $filtros[$id] = $valor;
            }
        }

        return array_slice($filtros, 0, self::FILTROS_MAXIMOS, true);
    }

    public function rules(): array
    {
        return [
            'pagina' => ['required', 'integer', 'min:1', 'max:'.self::PAGINA_MAXIMA],
            'q' => ['nullable', 'string', 'max:'.self::LARGO_MAXIMO_BUSQUEDA],
            'orden' => ['required', 'string', Rule::in(array_keys(CatalogoVitrina::ORDENES))],
            'ofertas' => ['boolean'],
            'f' => ['array', 'max:'.self::FILTROS_MAXIMOS],
            'f.*' => ['string', 'max:'.self::LARGO_MAXIMO_FILTRO],
        ];
    }

    public function orden(): string
    {
        return (string) $this->validated('orden');
    }

    public function soloOfertas(): bool
    {
        return (bool) $this->validated('ofertas');
    }

    /** @return array<int, string> */
    public function filtros(): array
    {
        return $this->validated('f') ?? [];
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
