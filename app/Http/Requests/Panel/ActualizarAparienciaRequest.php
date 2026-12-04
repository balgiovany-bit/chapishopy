<?php

namespace App\Http\Requests\Panel;

use App\Enums\PlantillaVitrina;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Rules\EnlaceRedSocial;
use App\Rules\ImagenSegura;
use App\Servicios\Vitrina\PersonalizacionVitrina as P;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Validation\Rule;

/**
 * Apariencia de la vitrina. Nada de lo que llega aquí se interpreta como
 * código: los colores son hexadecimales de seis dígitos (\z y no $, para que
 * un salto de línea final no pase), la plantilla es un valor del enum, las
 * imágenes se validan por su contenido y el bloque vitrina[...] solo admite
 * valores de las listas blancas de PersonalizacionVitrina. No acepta tienda_id.
 */
class ActualizarAparienciaRequest extends Solicitud
{
    public const KB_POR_IMAGEN = 5120;

    /** Textos de una sola línea: un salto de línea en un título no es contenido. */
    private const TEXTOS_DE_UNA_LINEA = ['anuncio', 'anuncio_2', 'anuncio_3', 'portada_antetitulo', 'portada_titulo', 'portada_subtitulo', 'portada_boton', 'nosotros_titulo', 'relacionados_titulo'];

    /** Se autoriza antes de validar: un empleado recibe 403, no errores de formulario. */
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(self::normalizar($this->all()) + [
            'quitar_logo' => $this->boolean('quitar_logo'),
            'quitar_banner' => $this->boolean('quitar_banner'),
        ]);
    }

    /**
     * Normalización de los campos de estilo, también para el editor de la
     * tienda, que los manda dentro de apariencia[...].
     *
     * @return array<string, mixed>
     */
    public static function normalizar(array $datos): array
    {
        $normalizados = ['mostrar_marca_plataforma' => filter_var($datos['mostrar_marca_plataforma'] ?? false, FILTER_VALIDATE_BOOLEAN)];

        $vitrina = $datos['vitrina'] ?? null;
        if (is_array($vitrina)) {
            foreach (self::TEXTOS_DE_UNA_LINEA as $campo) {
                if (is_string($vitrina[$campo] ?? null)) {
                    $vitrina[$campo] = trim(preg_replace('/\s+/u', ' ', $vitrina[$campo]) ?? '');
                }
            }
            $normalizados['vitrina'] = $vitrina;
        }

        return $normalizados;
    }

    public function rules(): array
    {
        $imagen = ['nullable', 'file', 'max:'.self::KB_POR_IMAGEN, 'mimes:jpg,jpeg,png,webp', new ImagenSegura];

        return self::reglasDeEstilo() + [
            'logo' => $imagen,
            'banner' => $imagen,
            'quitar_logo' => ['boolean'],
            'quitar_banner' => ['boolean'],
        ];
    }

    /**
     * Reglas de todo lo que no es archivo: colores, plantilla y el bloque
     * vitrina[...]. El editor de la tienda las usa con el prefijo «apariencia.».
     *
     * @return array<string, list<mixed>>
     */
    public static function reglasDeEstilo(string $prefijo = ''): array
    {
        $reglas = [
            'color_primario' => ['required', 'string', 'regex:'.TemaVitrina::PATRON_COLOR],
            'color_secundario' => ['required', 'string', 'regex:'.TemaVitrina::PATRON_COLOR],
            'plantilla' => ['required', 'string', Rule::enum(PlantillaVitrina::class)],
            'mostrar_marca_plataforma' => ['boolean'],

            'vitrina' => ['sometimes', 'array'],
            'vitrina.secciones' => ['sometimes', 'array:'.implode(',', array_keys(P::SECCIONES))],
            'vitrina.secciones.*' => ['array:visible,orden'],
            'vitrina.secciones.*.visible' => ['sometimes', 'boolean'],
            'vitrina.secciones.*.orden' => ['sometimes', 'integer', 'between:1,'.count(P::SECCIONES)],
            'vitrina.ventajas' => ['sometimes', 'array', 'max:'.P::MAXIMO_VENTAJAS],
            'vitrina.ventajas.*' => ['array:icono,texto'],
            'vitrina.ventajas.*.icono' => ['required', 'string', Rule::in(array_keys(P::ICONOS_VENTAJA))],
            'vitrina.ventajas.*.texto' => ['nullable', 'string', 'max:'.P::LARGOS['ventaja']],
            'vitrina.redes' => ['sometimes', 'array:'.implode(',', array_keys(P::REDES))],
            'vitrina.insignias' => ['sometimes', 'array', 'max:'.P::MAXIMO_INSIGNIAS],
            'vitrina.insignias.*' => ['array:icono,texto'],
            'vitrina.insignias.*.icono' => ['required', 'string', Rule::in(array_keys(P::ICONOS_VENTAJA))],
            'vitrina.insignias.*.texto' => ['nullable', 'string', 'max:'.P::LARGOS['insignia']],
        ];

        foreach (array_keys(P::BANDERAS) as $bandera) {
            $reglas["vitrina.{$bandera}"] = ['sometimes', 'boolean'];
        }

        foreach (P::OPCIONES as $campo => $opciones) {
            $reglas["vitrina.{$campo}"] = ['sometimes', 'string', Rule::in(array_map('strval', array_keys($opciones)))];
        }

        foreach (['anuncio', 'anuncio_2', 'anuncio_3', 'portada_antetitulo', 'portada_titulo', 'portada_subtitulo', 'portada_boton', 'nosotros_titulo', 'nosotros_texto', 'ficha_envios', 'relacionados_titulo'] as $campo) {
            $reglas["vitrina.{$campo}"] = ['nullable', 'string', 'max:'.P::LARGOS[$campo]];
        }

        foreach (array_keys(P::REDES) as $red) {
            $reglas["vitrina.redes.{$red}"] = ['nullable', 'string', new EnlaceRedSocial($red)];
        }

        return self::conPrefijo($reglas, $prefijo);
    }

    /**
     * El bloque vitrina[...] ya validado y normalizado, o null si el formulario
     * no lo trajo (entonces la personalización guardada no se toca).
     *
     * @return array<string, mixed>|null
     */
    public function personalizacion(): ?array
    {
        if (! is_array($this->input('vitrina'))) {
            return null;
        }

        return self::personalizacionDe($this->validated('vitrina') ?? []);
    }

    /**
     * El bloque vitrina[...] ya validado, listo para PersonalizacionVitrina.
     *
     * @return array<string, mixed>
     */
    public static function personalizacionDe(array $datos): array
    {
        foreach (array_keys(P::BANDERAS) as $bandera) {
            if (array_key_exists($bandera, $datos)) {
                $datos[$bandera] = filter_var($datos[$bandera], FILTER_VALIDATE_BOOLEAN);
            }
        }

        // Secciones visibles, ordenadas por la posición elegida; a igual posición, por su orden de siempre.
        if (array_key_exists('secciones', $datos)) {
            $base = array_flip(array_keys(P::SECCIONES));
            $visibles = array_filter($datos['secciones'], fn ($s) => filter_var($s['visible'] ?? false, FILTER_VALIDATE_BOOLEAN));
            uksort($visibles, fn ($a, $b) => [(int) ($visibles[$a]['orden'] ?? 99), $base[$a]] <=> [(int) ($visibles[$b]['orden'] ?? 99), $base[$b]]);
            $datos['secciones'] = array_keys($visibles);
        }

        // Una fila de ventaja o de garantía sin texto es una fila que el comercio dejó vacía.
        foreach (['ventajas', 'insignias'] as $lista) {
            if (array_key_exists($lista, $datos)) {
                $datos[$lista] = array_values(array_filter(
                    array_map(fn ($v) => ['icono' => $v['icono'], 'texto' => (string) ($v['texto'] ?? '')], $datos[$lista]),
                    fn ($v) => $v['texto'] !== '',
                ));
            }
        }

        return $datos;
    }

    public function messages(): array
    {
        return self::mensajes();
    }

    /** @return array<string, string> */
    public static function mensajes(string $prefijo = ''): array
    {
        return self::conPrefijo([
            'color_primario.regex' => 'Escriba el color como #RRGGBB, por ejemplo #17644E.',
            'color_secundario.regex' => 'Escriba el color como #RRGGBB, por ejemplo #FBB324.',
            'logo.mimes' => 'El logo debe ser JPG, PNG o WebP.',
            'banner.mimes' => 'La portada debe ser JPG, PNG o WebP.',
            'logo.max' => 'El logo debe pesar como máximo 5 MB.',
            'banner.max' => 'La portada debe pesar como máximo 5 MB.',
            'vitrina.ventajas.max' => 'Puede mostrar hasta '.P::MAXIMO_VENTAJAS.' ventajas.',
            'vitrina.insignias.max' => 'Puede mostrar hasta '.P::MAXIMO_INSIGNIAS.' garantías.',
            'vitrina.*.in' => 'Elija una de las opciones de la lista.',
        ], $prefijo);
    }

    public function attributes(): array
    {
        return self::atributos();
    }

    /** @return array<string, string> */
    public static function atributos(string $prefijo = ''): array
    {
        return self::conPrefijo([
            'color_primario' => 'el color principal',
            'color_secundario' => 'el color de acento',
            'plantilla' => 'la plantilla',
            'logo' => 'el logo',
            'banner' => 'la imagen de portada',
            'vitrina.anuncio' => 'el anuncio',
            'vitrina.anuncio_2' => 'el segundo mensaje del anuncio',
            'vitrina.anuncio_3' => 'el tercer mensaje del anuncio',
            'vitrina.portada_antetitulo' => 'el texto pequeño de la portada',
            'vitrina.portada_titulo' => 'el título de la portada',
            'vitrina.portada_subtitulo' => 'el texto de la portada',
            'vitrina.portada_boton' => 'el texto del botón',
            'vitrina.nosotros_titulo' => 'el título de «Sobre nosotros»',
            'vitrina.nosotros_texto' => 'el texto de «Sobre nosotros»',
            'vitrina.ventajas.*.texto' => 'el texto de la ventaja',
            'vitrina.insignias.*.texto' => 'el texto de la garantía',
            'vitrina.ficha_envios' => 'el texto de envíos y devoluciones',
            'vitrina.relacionados_titulo' => 'el título de los productos relacionados',
        ], $prefijo);
    }

    /**
     * @template T
     *
     * @param  array<string, T>  $arreglo
     * @return array<string, T>
     */
    private static function conPrefijo(array $arreglo, string $prefijo): array
    {
        return $prefijo === '' ? $arreglo : array_combine(array_map(fn (string $clave) => $prefijo.$clave, array_keys($arreglo)), $arreglo);
    }
}
