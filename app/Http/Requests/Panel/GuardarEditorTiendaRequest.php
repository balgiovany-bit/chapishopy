<?php

namespace App\Http\Requests\Panel;

use App\Models\TiendaApariencia;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioApariencia;

/**
 * El guardado único del editor de la tienda: las secciones de siempre y,
 * si el editor las trae, las pestañas de estilo (apariencia[...]) y de menú
 * (menu[...]). Cada parte se valida con las mismas reglas que sus pantallas
 * de antes (ActualizarAparienciaRequest y GuardarMenuVitrinaRequest), así que
 * nada entra por aquí que allá se rechace. Si una parte falla, no se guarda
 * ninguna. No acepta tienda_id.
 *
 * El logo no viaja como archivo: se sube aparte al elegirlo (como las
 * imágenes de las secciones) y aquí llega su public_id, que solo puede ser de
 * la carpeta de apariencia de esta tienda y nunca el banner.
 */
class GuardarEditorTiendaRequest extends GuardarPaginaInicioRequest
{
    /** Se autoriza antes de validar: un empleado recibe 403, no errores de formulario. */
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $apariencia = $this->input('apariencia');
        if (is_array($apariencia)) {
            $this->merge(['apariencia' => ActualizarAparienciaRequest::normalizar($apariencia) + $apariencia]);
        }
    }

    public function rules(): array
    {
        $reglas = parent::rules() + [
            'apariencia' => ['sometimes', 'array'],
            'menu' => ['sometimes', 'array'],
        ];

        // Cada pestaña se valida solo si vino: guardar solo secciones sigue funcionando.
        if (is_array($this->input('apariencia'))) {
            $reglas += ActualizarAparienciaRequest::reglasDeEstilo('apariencia.') + [
                'apariencia.logo' => ['nullable', 'string', 'max:120', 'regex:'.app(ServicioApariencia::class)->patronLogo(), 'not_in:'.($this->bannerActual() ?? '')],
            ];
        }
        if (is_array($this->input('menu'))) {
            $reglas += GuardarMenuVitrinaRequest::reglasMenu('menu.');
        }

        return $reglas;
    }

    /**
     * La pestaña de estilo, lista para ServicioApariencia, o null si el editor
     * no la trajo.
     *
     * «cambiarLogo» es falso si el editor no mandó el campo; con el campo vacío
     * se quita el logo.
     *
     * @return array{datos: array<string, mixed>, cambiarLogo: bool, logo: ?string, personalizacion: array<string, mixed>}|null
     */
    public function apariencia(): ?array
    {
        $validada = $this->validated('apariencia');
        if (! is_array($validada)) {
            return null;
        }

        return [
            'datos' => array_intersect_key($validada, array_flip(['color_primario', 'color_secundario', 'plantilla', 'mostrar_marca_plataforma'])),
            'cambiarLogo' => array_key_exists('logo', $validada),
            'logo' => $validada['logo'] ?? null,
            'personalizacion' => ActualizarAparienciaRequest::personalizacionDe($validada['vitrina'] ?? []),
        ];
    }

    /** @return array<string, mixed>|null */
    public function menu(): ?array
    {
        $validado = $this->validated('menu');

        return is_array($validado) ? $validado : null;
    }

    public function messages(): array
    {
        return ActualizarAparienciaRequest::mensajes('apariencia.') + GuardarMenuVitrinaRequest::mensajes('menu.') + [
            'apariencia.logo.regex' => 'Ese logo no es de su tienda. Vuelva a subirlo.',
            'apariencia.logo.not_in' => 'Ese logo no es de su tienda. Vuelva a subirlo.',
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ActualizarAparienciaRequest::atributos('apariencia.') + GuardarMenuVitrinaRequest::atributos('menu.');
    }

    private function bannerActual(): ?string
    {
        return TiendaApariencia::value('banner_public_id');
    }
}
