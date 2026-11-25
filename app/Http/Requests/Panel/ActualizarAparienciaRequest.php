<?php

namespace App\Http\Requests\Panel;

use App\Enums\PlantillaVitrina;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Rules\ImagenSegura;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Validation\Rule;

/**
 * Apariencia de la vitrina. Nada de lo que llega aquí se interpreta como
 * código: los colores son hexadecimales de seis dígitos (\z y no $, para que
 * un salto de línea final no pase), la plantilla es un valor del enum y las
 * imágenes se validan por su contenido. No acepta tienda_id.
 */
class ActualizarAparienciaRequest extends Solicitud
{
    public const KB_POR_IMAGEN = 5120;

    /** Se autoriza antes de validar: un empleado recibe 403, no errores de formulario. */
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'mostrar_marca_plataforma' => $this->boolean('mostrar_marca_plataforma'),
            'quitar_logo' => $this->boolean('quitar_logo'),
            'quitar_banner' => $this->boolean('quitar_banner'),
        ]);
    }

    public function rules(): array
    {
        $imagen = ['nullable', 'file', 'max:'.self::KB_POR_IMAGEN, 'mimes:jpg,jpeg,png,webp', new ImagenSegura];

        return [
            'color_primario' => ['required', 'string', 'regex:'.TemaVitrina::PATRON_COLOR],
            'color_secundario' => ['required', 'string', 'regex:'.TemaVitrina::PATRON_COLOR],
            'plantilla' => ['required', 'string', Rule::enum(PlantillaVitrina::class)],
            'mostrar_marca_plataforma' => ['boolean'],
            'logo' => $imagen,
            'banner' => $imagen,
            'quitar_logo' => ['boolean'],
            'quitar_banner' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'color_primario.regex' => 'Escriba el color como #RRGGBB, por ejemplo #17644E.',
            'color_secundario.regex' => 'Escriba el color como #RRGGBB, por ejemplo #FBB324.',
            'logo.mimes' => 'El logo debe ser JPG, PNG o WebP.',
            'banner.mimes' => 'La portada debe ser JPG, PNG o WebP.',
            'logo.max' => 'El logo debe pesar como máximo 5 MB.',
            'banner.max' => 'La portada debe pesar como máximo 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'color_primario' => 'el color principal',
            'color_secundario' => 'el color de acento',
            'plantilla' => 'la plantilla',
            'logo' => 'el logo',
            'banner' => 'la imagen de portada',
        ];
    }
}
