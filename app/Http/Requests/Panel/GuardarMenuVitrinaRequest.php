<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Servicios\Vitrina\MenuVitrina;
use Illuminate\Validation\Rule;

/**
 * Menú de la vitrina. Cada renglón trae un texto y un destino de la lista
 * (inicio, catálogo, categoria:12…) o «otro» con un enlace https. Los
 * renglones vacíos se ignoran. MenuVitrina vuelve a normalizar al guardar.
 */
class GuardarMenuVitrinaRequest extends Solicitud
{
    private const DESTINO = '/^(inicio|catalogo|ofertas|whatsapp|otro|(categoria|pagina|producto):[1-9][0-9]{0,9})\z/';

    public function rules(): array
    {
        return self::reglasMenu();
    }

    /**
     * Las reglas del menú. El editor de la tienda las usa con el prefijo
     * «menu.»; las referencias entre campos llevan el mismo prefijo.
     *
     * @return array<string, list<mixed>>
     */
    public static function reglasMenu(string $prefijo = ''): array
    {
        $destino = ['nullable', 'string', 'max:40', 'regex:'.self::DESTINO];
        $url = ['nullable', 'string', 'max:255', 'url:https', 'starts_with:https://'];

        return [
            "{$prefijo}modo" => ['required', Rule::in(['automatico', 'propio'])],
            "{$prefijo}estilo" => ['required', Rule::in(array_keys(MenuVitrina::ESTILOS))],
            "{$prefijo}elementos" => ['nullable', 'array', 'max:'.MenuVitrina::MAXIMO],
            "{$prefijo}elementos.*" => ['array:texto,destino,url'],
            "{$prefijo}elementos.*.texto" => ['nullable', 'string', 'max:'.MenuVitrina::MAXIMO_TEXTO],
            "{$prefijo}elementos.*.destino" => $destino,
            "{$prefijo}elementos.*.url" => [...$url, "required_if:{$prefijo}elementos.*.destino,otro"],
            "{$prefijo}boton_texto" => ['nullable', 'string', 'max:'.MenuVitrina::MAXIMO_TEXTO_BOTON],
            "{$prefijo}boton_destino" => [...$destino, "required_with:{$prefijo}boton_texto"],
            "{$prefijo}boton_url" => [...$url, "required_if:{$prefijo}boton_destino,otro"],
        ];
    }

    public function messages(): array
    {
        return self::mensajes();
    }

    /** @return array<string, string> */
    public static function mensajes(string $prefijo = ''): array
    {
        return [
            "{$prefijo}elementos.*.url.required_if" => 'Pegue el enlace del otro sitio.',
            "{$prefijo}elementos.*.url.url" => 'El enlace debe empezar con https://',
            "{$prefijo}elementos.*.url.starts_with" => 'El enlace debe empezar con https://',
            "{$prefijo}boton_url.url" => 'El enlace debe empezar con https://',
            "{$prefijo}boton_url.starts_with" => 'El enlace debe empezar con https://',
            "{$prefijo}boton_destino.required_with" => 'Elija a dónde lleva el botón.',
        ];
    }

    public function attributes(): array
    {
        return self::atributos();
    }

    /** @return array<string, string> */
    public static function atributos(string $prefijo = ''): array
    {
        return ["{$prefijo}estilo" => 'el estilo', "{$prefijo}modo" => 'el tipo de menú', "{$prefijo}boton_texto" => 'el texto del botón'];
    }
}
