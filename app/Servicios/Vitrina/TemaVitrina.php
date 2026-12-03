<?php

namespace App\Servicios\Vitrina;

use App\Enums\FuncionPlan;
use App\Enums\PlantillaVitrina;
use App\Models\TiendaApariencia;

/**
 * Lo que la vitrina necesita de la apariencia de una tienda, ya validado.
 *
 * Los colores vuelven a comprobarse aquí aunque el formulario ya los validó:
 * lo que se imprime dentro de un <style> nunca debe depender de que una sola
 * capa haya hecho bien su trabajo. Un valor raro cae al color por defecto.
 */
final class TemaVitrina
{
    public const PATRON_COLOR = '/^#[0-9A-F]{6}\z/i';

    public const PRIMARIO_POR_DEFECTO = '#17644E';

    public const SECUNDARIO_POR_DEFECTO = '#FBB324';

    /**
     * Paletas sugeridas en el panel: tonos medios y calmados, con texto
     * blanco legible sobre el principal (contraste WCAG AA de 4.5 o más).
     *
     * @var list<array{0: string, 1: string, 2: string}> nombre, principal, acento
     */
    public const PALETAS = [
        ['Jade y maíz', '#17644E', '#FBB324'],
        ['Café de altura', '#6B3E26', '#E9B872'],
        ['Añil', '#2F4B7C', '#F2A65A'],
        ['Barro', '#9A3412', '#F3C98B'],
        ['Bosque', '#2F5D50', '#D9A441'],
        ['Ciruela', '#6D2E46', '#E8B4B8'],
        ['Lago', '#1E6A85', '#F4C95D'],
        ['Pizarra', '#3F4A5A', '#E2B563'],
    ];

    private const TINTA_CLARA = '#FFFFFF';

    private const TINTA_OSCURA = '#1C1917';

    private function __construct(
        public readonly PlantillaVitrina $plantilla,
        public readonly string $primario,
        public readonly string $secundario,
        public readonly ?string $logo,
        public readonly ?string $banner,
        public readonly bool $mostrarMarcaPlataforma,
        public readonly PersonalizacionVitrina $personalizacion,
    ) {}

    /**
     * @param  list<FuncionPlan>|null  $funciones  las del plan vigente; null = sin recortar (vista previa del panel)
     */
    public static function desde(?TiendaApariencia $apariencia, ?PersonalizacionVitrina $personalizacion = null, ?array $funciones = null): self
    {
        $personalizacion ??= PersonalizacionVitrina::porDefecto();
        $mostrarMarca = $apariencia?->mostrar_marca_plataforma ?? true;

        if ($funciones !== null) {
            $personalizacion = $personalizacion->limitadaA($funciones);
            // Sin la función del plan, la marca de la plataforma se muestra siempre.
            $mostrarMarca = $mostrarMarca || ! in_array(FuncionPlan::QuitarMarca, $funciones, true);
        }

        return new self(
            $apariencia?->plantilla ?? PlantillaVitrina::Clasica,
            self::color($apariencia?->color_primario, self::PRIMARIO_POR_DEFECTO),
            self::color($apariencia?->color_secundario, self::SECUNDARIO_POR_DEFECTO),
            $apariencia?->logo_public_id,
            $apariencia?->banner_public_id,
            $mostrarMarca,
            $personalizacion,
        );
    }

    /**
     * Atributos data-* del <body> de la vitrina. El CSS decide con ellos
     * tipografía, esquinas, fondo, portada y pie: ningún estilo en línea, y
     * todos los valores salen de listas blancas.
     *
     * @return array<string, string>
     */
    public function atributos(): array
    {
        $p = $this->personalizacion;

        return [
            'data-plantilla' => $this->plantilla->value,
            'data-tipografia' => $p->tipografiaEfectiva($this->plantilla),
            'data-esquinas' => $p->esquinas,
            'data-fondo' => $p->fondo,
            'data-portada' => $p->portadaEstilo,
            'data-pie' => $p->pie,
            'data-botones' => $p->botones,
            'data-titulos' => $p->colorTitulos,
            'data-iconos' => $p->iconos,
            'data-iconos-fondo' => $p->iconosFondo,
        ];
    }

    /** @return list<string> */
    public function fuentes(): array
    {
        return $this->personalizacion->fuentes($this->plantilla);
    }

    /**
     * Variables CSS que se inyectan en un <style nonce>. Incluyen el color de
     * texto legible sobre cada color y una "tinta" para texto sobre blanco:
     * un primario muy claro no sirve para escribir precios.
     *
     * @return array<string, string>
     */
    public function variablesCss(): array
    {
        return [
            '--color-tienda' => $this->primario,
            '--color-tienda-texto' => self::textoSobre($this->primario),
            '--color-tienda-tinta' => self::contraste($this->primario, self::TINTA_CLARA) >= 3.0 ? $this->primario : self::TINTA_OSCURA,
            '--color-tienda-secundario' => $this->secundario,
            '--color-tienda-secundario-texto' => self::textoSobre($this->secundario),
        ];
    }

    /** Bloque listo para el <style>: solo nombres fijos y valores ya validados. */
    public function declaracionesCss(): string
    {
        return collect($this->variablesCss())
            ->map(fn (string $valor, string $variable) => "{$variable}: {$valor};")
            ->implode(' ');
    }

    private static function color(?string $valor, string $porDefecto): string
    {
        return is_string($valor) && preg_match(self::PATRON_COLOR, $valor) === 1 ? strtoupper($valor) : $porDefecto;
    }

    /** Blanco u oscuro, el que tenga más contraste (WCAG). */
    private static function textoSobre(string $fondo): string
    {
        return self::contraste($fondo, self::TINTA_CLARA) >= self::contraste($fondo, self::TINTA_OSCURA)
            ? self::TINTA_CLARA
            : self::TINTA_OSCURA;
    }

    public static function contraste(string $a, string $b): float
    {
        $claro = max(self::luminancia($a), self::luminancia($b));
        $oscuro = min(self::luminancia($a), self::luminancia($b));

        return ($claro + 0.05) / ($oscuro + 0.05);
    }

    /** Luminancia relativa de WCAG 2. Cálculo de presentación, no de dinero. */
    private static function luminancia(string $hex): float
    {
        $canales = array_map(function (string $par) {
            $c = hexdec($par) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $canales[0] + 0.7152 * $canales[1] + 0.0722 * $canales[2];
    }
}
