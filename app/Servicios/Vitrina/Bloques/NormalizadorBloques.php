<?php

namespace App\Servicios\Vitrina\Bloques;

use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * Pasa cualquier arreglo por el esquema de EsquemaBloques. Se aplica al
 * guardar y otra vez al leer: un dato raro en la base cae al valor por
 * defecto, nunca llega a la página tal cual.
 *
 * - Textos: sin caracteres de control, recortados al máximo. Se imprimen
 *   siempre escapados; nada de lo que escribe el comercio es HTML.
 * - Imágenes: solo public_id de esta tienda (tiendas/{id}/bloques|apariencia/ULID).
 * - Enlaces: destinos internos por id o una URL https sin usuario ni puerto.
 */
final class NormalizadorBloques
{
    private const PATRON_ID = '/^[a-z0-9]{6,16}\z/';

    public function __construct(private readonly int $tiendaId) {}

    /**
     * @return list<array{id: string, tipo: string, visible: bool, ajustes: array<string, mixed>}>
     */
    public function bloques(mixed $datos): array
    {
        if (! is_array($datos)) {
            return [];
        }

        $bloques = [];
        $ids = [];

        foreach (array_values($datos) as $bloque) {
            if (! is_array($bloque) || ! is_string($bloque['tipo'] ?? null) || ! EsquemaBloques::existe($bloque['tipo'])) {
                continue;
            }

            $id = is_string($bloque['id'] ?? null) && preg_match(self::PATRON_ID, $bloque['id']) === 1 && ! isset($ids[$bloque['id']])
                ? $bloque['id']
                : self::nuevoId();
            $ids[$id] = true;

            $bloques[] = [
                'id' => $id,
                'tipo' => $bloque['tipo'],
                'visible' => is_bool($bloque['visible'] ?? null) ? $bloque['visible'] : true,
                'ajustes' => $this->ajustes($bloque['tipo'], $bloque['ajustes'] ?? []),
            ];

            if (count($bloques) === EsquemaBloques::MAXIMO_BLOQUES) {
                break;
            }
        }

        return $bloques;
    }

    /** @return array<string, mixed> */
    public function ajustes(string $tipo, mixed $ajustes): array
    {
        $definicion = EsquemaBloques::tipo($tipo);

        return $definicion === null ? [] : $this->campos($definicion['campos'], is_array($ajustes) ? $ajustes : []);
    }

    /**
     * Un elemento nuevo de una lista, con los valores por defecto de sus campos.
     *
     * @param  array<string, array<string, mixed>>  $campos
     * @return array<string, mixed>
     */
    public function elemento(array $campos): array
    {
        return $this->campos($campos, []);
    }

    public static function nuevoId(): string
    {
        return Str::lower(Str::random(10));
    }

    /**
     * @param  array<string, array<string, mixed>>  $campos
     * @return array<string, mixed>
     */
    private function campos(array $campos, array $valores): array
    {
        $resultado = [];

        foreach ($campos as $nombre => $campo) {
            $resultado[$nombre] = array_key_exists($nombre, $valores)
                ? $this->valor($campo, $valores[$nombre])
                : $this->porDefecto($campo);
        }

        return $resultado;
    }

    private function porDefecto(array $campo): mixed
    {
        return match ($campo['tipo']) {
            'lista' => array_map(fn ($elemento) => $this->campos($campo['campos'], is_array($elemento) ? $elemento : []), $campo['defecto'] ?? [[]]),
            default => $this->valor($campo, $campo['defecto'] ?? null),
        };
    }

    private function valor(array $campo, mixed $valor): mixed
    {
        return match ($campo['tipo']) {
            'texto' => $this->texto($valor, $campo['max'], false),
            'parrafo' => $this->texto($valor, $campo['max'], true),
            'opcion' => $this->opcion($valor, $campo['opciones'], $campo['defecto'] ?? null),
            'esquema' => $this->opcion($valor, EsquemaBloques::ESQUEMAS, $campo['defecto'] ?? 'claro'),
            'icono' => $this->opcion($valor, EsquemaBloques::ICONOS, $campo['defecto'] ?? null),
            'bandera' => is_bool($valor) ? $valor : (bool) ($campo['defecto'] ?? false),
            'numero' => $this->numero($valor, $campo),
            'imagen' => $this->imagen($valor),
            'enlace' => self::enlace($valor),
            'categoria' => is_numeric($valor) && (int) $valor > 0 ? (int) $valor : null,
            'productos' => $this->productos($valor, $campo['max']),
            'fecha' => $this->fecha($valor),
            'lista' => $this->lista($valor, $campo),
        };
    }

    private function texto(mixed $valor, int $maximo, bool $parrafo): string
    {
        if (! is_string($valor) && ! is_int($valor)) {
            return '';
        }

        // Sin strip_tags: la salida siempre se escapa, y «menos de <Q100» es texto válido.
        $texto = str_replace("\r\n", "\n", (string) $valor);
        // Fuera los caracteres de control; en un párrafo se conservan los saltos de línea.
        $texto = (string) preg_replace($parrafo ? '/[^\P{C}\n]/u' : '/\p{C}/u', $parrafo ? '' : ' ', $texto);
        $texto = $parrafo ? (string) preg_replace("/\n{3,}/", "\n\n", $texto) : (string) preg_replace('/\s+/u', ' ', $texto);

        return mb_substr(trim($texto), 0, $maximo);
    }

    private function opcion(mixed $valor, array $opciones, ?string $defecto): string
    {
        $permitidas = array_map('strval', array_keys($opciones));
        $valor = is_int($valor) ? (string) $valor : $valor;

        if (is_string($valor) && in_array($valor, $permitidas, true)) {
            return $valor;
        }

        return $defecto !== null && in_array($defecto, $permitidas, true) ? $defecto : $permitidas[0];
    }

    private function numero(mixed $valor, array $campo): int
    {
        if (! is_numeric($valor)) {
            return (int) $campo['defecto'];
        }

        $paso = max(1, (int) ($campo['paso'] ?? 1));
        $numero = (int) round(((float) $valor - $campo['min']) / $paso) * $paso + $campo['min'];

        return max($campo['min'], min($campo['max'], $numero));
    }

    private function imagen(mixed $valor): ?string
    {
        $patron = '#^tiendas/'.$this->tiendaId.'/(bloques|apariencia)/[0-9a-z]{26}\z#';

        return $this->tiendaId > 0 && is_string($valor) && preg_match($patron, $valor) === 1 ? $valor : null;
    }

    public static function enlace(mixed $valor): string
    {
        if (! is_string($valor)) {
            return '';
        }

        $valor = trim($valor);

        if (in_array($valor, ['catalogo', 'inicio', 'ofertas', 'whatsapp'], true)
            || preg_match('/^(categoria|producto|pagina):[1-9][0-9]{0,9}\z/', $valor) === 1) {
            return $valor;
        }

        if (mb_strlen($valor) > 255 || preg_match('/[\s"\'<>\\\\`]/', $valor) === 1) {
            return '';
        }

        $partes = parse_url($valor);

        return is_array($partes)
            && strtolower($partes['scheme'] ?? '') === 'https'
            && ($partes['host'] ?? '') !== ''
            && ! isset($partes['user'])
            && ! isset($partes['pass'])
            && ! isset($partes['port'])
            ? $valor
            : '';
    }

    /** @return list<int> */
    private function productos(mixed $valor, int $maximo): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $ids = array_values(array_unique(array_map('intval', array_filter($valor, fn ($id) => is_numeric($id) && (int) $id > 0))));

        return array_slice($ids, 0, $maximo);
    }

    private function fecha(mixed $valor): ?string
    {
        if (! is_string($valor) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $valor) !== 1) {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valor);

        return $fecha !== false && $fecha->format('Y-m-d\TH:i') === $valor ? $valor : null;
    }

    /** @return list<array<string, mixed>> */
    private function lista(mixed $valor, array $campo): array
    {
        if (! is_array($valor)) {
            return $this->porDefecto($campo);
        }

        $elementos = array_map(
            fn ($elemento) => $this->campos($campo['campos'], is_array($elemento) ? $elemento : []),
            array_slice(array_values($valor), 0, $campo['max']),
        );

        return count($elementos) < ($campo['min'] ?? 0) ? $this->porDefecto($campo) : $elementos;
    }
}
