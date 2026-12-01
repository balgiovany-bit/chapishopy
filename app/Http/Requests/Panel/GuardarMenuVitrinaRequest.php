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
        $destino = ['nullable', 'string', 'max:40', 'regex:'.self::DESTINO];
        $url = ['nullable', 'string', 'max:255', 'url:https', 'starts_with:https://'];

        return [
            'modo' => ['required', Rule::in(['automatico', 'propio'])],
            'estilo' => ['required', Rule::in(array_keys(MenuVitrina::ESTILOS))],
            'elementos' => ['nullable', 'array', 'max:'.MenuVitrina::MAXIMO],
            'elementos.*.texto' => ['nullable', 'string', 'max:'.MenuVitrina::MAXIMO_TEXTO],
            'elementos.*.destino' => $destino,
            'elementos.*.url' => [...$url, 'required_if:elementos.*.destino,otro'],
            'boton_texto' => ['nullable', 'string', 'max:'.MenuVitrina::MAXIMO_TEXTO_BOTON],
            'boton_destino' => [...$destino, 'required_with:boton_texto'],
            'boton_url' => [...$url, 'required_if:boton_destino,otro'],
        ];
    }

    public function messages(): array
    {
        return [
            'elementos.*.url.required_if' => 'Pegue el enlace del otro sitio.',
            'elementos.*.url.url' => 'El enlace debe empezar con https://',
            'elementos.*.url.starts_with' => 'El enlace debe empezar con https://',
            'boton_url.url' => 'El enlace debe empezar con https://',
            'boton_url.starts_with' => 'El enlace debe empezar con https://',
            'boton_destino.required_with' => 'Elija a dónde lleva el botón.',
        ];
    }

    public function attributes(): array
    {
        return ['estilo' => 'el estilo', 'modo' => 'el tipo de menú', 'boton_texto' => 'el texto del botón'];
    }
}
