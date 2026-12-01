<?php

namespace App\Servicios\Vitrina;

use App\Servicios\Vitrina\Bloques\NormalizadorBloques;

/**
 * Menú del encabezado de la vitrina. Se guarda como JSON en
 * tienda_configuraciones y se normaliza al guardar y otra vez al leer:
 * estilos de una lista blanca, textos recortados y enlaces solo de la lista
 * de destinos o https (los mismos que aceptan las secciones del editor).
 *
 * "automatico" muestra las categorías, como siempre; "propio", los enlaces
 * que eligió el dueño.
 */
final readonly class MenuVitrina
{
    public const CLAVE = 'vitrina_menu';

    public const MAXIMO = 8;

    public const MAXIMO_TEXTO = 30;

    public const MAXIMO_TEXTO_BOTON = 24;

    public const ESTILOS = [
        'simple' => 'El de su plantilla',
        'pildora' => 'Botones redondeados',
        'subrayado' => 'Subrayado',
        'mayusculas' => 'Mayúsculas espaciadas',
    ];

    /**
     * @param  list<array{texto: string, enlace: string}>  $elementos
     * @param  array{texto: string, enlace: string}|null  $boton
     */
    private function __construct(
        public bool $propio,
        public array $elementos,
        public string $estilo,
        public ?array $boton,
    ) {}

    public static function desdeJson(?string $json): self
    {
        $datos = is_string($json) ? json_decode($json, true) : null;

        return self::desdeArreglo(is_array($datos) ? $datos : []);
    }

    public static function desdeArreglo(array $datos): self
    {
        $elementos = [];
        foreach (array_slice(is_array($datos['elementos'] ?? null) ? $datos['elementos'] : [], 0, self::MAXIMO * 2) as $elemento) {
            $limpio = is_array($elemento) ? self::enlace($elemento, self::MAXIMO_TEXTO) : null;
            if ($limpio !== null && count($elementos) < self::MAXIMO) {
                $elementos[] = $limpio;
            }
        }

        $estilo = is_string($datos['estilo'] ?? null) && isset(self::ESTILOS[$datos['estilo']]) ? $datos['estilo'] : 'simple';
        $boton = is_array($datos['boton'] ?? null) ? self::enlace($datos['boton'], self::MAXIMO_TEXTO_BOTON) : null;

        return new self(($datos['modo'] ?? null) === 'propio', $elementos, $estilo, $boton);
    }

    /** @return array{modo: string, elementos: list<array{texto: string, enlace: string}>, estilo: string, boton: array{texto: string, enlace: string}|null} */
    public function aArreglo(): array
    {
        return [
            'modo' => $this->propio ? 'propio' : 'automatico',
            'elementos' => $this->elementos,
            'estilo' => $this->estilo,
            'boton' => $this->boton,
        ];
    }

    /** @return array{texto: string, enlace: string}|null */
    private static function enlace(array $datos, int $maximo): ?array
    {
        $texto = is_string($datos['texto'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $datos['texto']) ?? '') : '';
        $enlace = NormalizadorBloques::enlace($datos['enlace'] ?? null);

        if ($texto === '' || $enlace === '') {
            return null;
        }

        return ['texto' => mb_substr($texto, 0, $maximo), 'enlace' => $enlace];
    }
}
