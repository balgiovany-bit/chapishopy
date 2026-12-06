<?php

namespace App\Servicios\Vitrina;

use App\Enums\FuncionPlan;

/**
 * Estilos de un clic de la pestaña Estilo del editor: combinaciones listas de
 * plantilla, colores y personalización. Solo llenan el formulario; lo que se
 * guarda pasa por las validaciones de siempre. Los colores son los de
 * TemaVitrina::PALETAS y cada valor sale de PersonalizacionVitrina::OPCIONES
 * (la prueba lo comprueba).
 */
final class EstilosVitrina
{
    public const ESTILOS = [
        [
            'nombre' => 'Mercado',
            'descripcion' => 'Alegre y con mucho surtido a la vista.',
            'plantilla' => 'clasica', 'color_primario' => '#17644E', 'color_secundario' => '#FBB324',
            'vitrina' => ['tipografia' => 'fuerte', 'esquinas' => 'suaves', 'fondo' => 'marfil', 'pie' => 'oscuro', 'color_titulos' => 'oscuro', 'botones' => 'relleno', 'tarjeta' => 'borde'],
        ],
        [
            'nombre' => 'Boutique',
            'descripcion' => 'Elegante y con aire, para ropa, joyas y regalos.',
            'plantilla' => 'minimalista', 'color_primario' => '#6D2E46', 'color_secundario' => '#E8B4B8',
            'vitrina' => ['tipografia' => 'elegante', 'esquinas' => 'rectas', 'fondo' => 'blanco', 'pie' => 'claro', 'color_titulos' => 'tienda', 'botones' => 'contorno', 'tarjeta' => 'plana'],
        ],
        [
            'nombre' => 'Cafetería',
            'descripcion' => 'Cálido y casero, para café, pan y comida.',
            'plantilla' => 'moderna', 'color_primario' => '#6B3E26', 'color_secundario' => '#E9B872',
            'vitrina' => ['tipografia' => 'amable', 'esquinas' => 'redondeadas', 'fondo' => 'marfil', 'pie' => 'tenue', 'color_titulos' => 'tienda', 'botones' => 'pildora', 'tarjeta' => 'sombra'],
        ],
        [
            'nombre' => 'Tecnología',
            'descripcion' => 'Limpio y directo, para electrónica y repuestos.',
            'plantilla' => 'moderna', 'color_primario' => '#2F4B7C', 'color_secundario' => '#F2A65A',
            'vitrina' => ['tipografia' => 'geometrica', 'esquinas' => 'suaves', 'fondo' => 'blanco', 'pie' => 'oscuro', 'color_titulos' => 'oscuro', 'botones' => 'relleno', 'tarjeta' => 'borde'],
        ],
        [
            'nombre' => 'Natural',
            'descripcion' => 'Sereno, para plantas, bienestar y productos naturales.',
            'plantilla' => 'minimalista', 'color_primario' => '#2F5D50', 'color_secundario' => '#D9A441',
            'vitrina' => ['tipografia' => 'sistema', 'esquinas' => 'redondeadas', 'fondo' => 'piedra', 'pie' => 'tenue', 'color_titulos' => 'tienda', 'botones' => 'pildora', 'tarjeta' => 'plana'],
        ],
        [
            'nombre' => 'Artesanía',
            'descripcion' => 'Tradicional, para tejidos, cerámica y hecho a mano.',
            'plantilla' => 'clasica', 'color_primario' => '#9A3412', 'color_secundario' => '#F3C98B',
            'vitrina' => ['tipografia' => 'clasica', 'esquinas' => 'suaves', 'fondo' => 'marfil', 'pie' => 'oscuro', 'color_titulos' => 'tienda', 'botones' => 'mayusculas', 'tarjeta' => 'borde'],
        ],
        [
            'nombre' => 'Fresco',
            'descripcion' => 'Luminoso, para deporte, playa y viajes.',
            'plantilla' => 'moderna', 'color_primario' => '#1E6A85', 'color_secundario' => '#F4C95D',
            'vitrina' => ['tipografia' => 'moderna', 'esquinas' => 'redondeadas', 'fondo' => 'blanco', 'pie' => 'tenue', 'color_titulos' => 'oscuro', 'botones' => 'pildora', 'tarjeta' => 'sombra'],
        ],
        [
            'nombre' => 'Sobrio',
            'descripcion' => 'Serio y ordenado, para servicios, oficina y mayoreo.',
            'plantilla' => 'clasica', 'color_primario' => '#3F4A5A', 'color_secundario' => '#E2B563',
            'vitrina' => ['tipografia' => 'moderna', 'esquinas' => 'rectas', 'fondo' => 'piedra', 'pie' => 'oscuro', 'color_titulos' => 'oscuro', 'botones' => 'contorno', 'tarjeta' => 'borde'],
        ],
    ];

    /**
     * Nombre del campo del formulario => valor. Sin «tipografías adicionales»
     * en el plan, la letra se queda como está: no se ofrece lo que no se verá.
     *
     * @param  array{plantilla: string, color_primario: string, color_secundario: string, vitrina: array<string, string>}  $estilo
     * @param  list<FuncionPlan>  $funciones
     * @return array<string, string>
     */
    public static function campos(array $estilo, array $funciones): array
    {
        $campos = [
            'apariencia[plantilla]' => $estilo['plantilla'],
            'apariencia[color_primario]' => $estilo['color_primario'],
            'apariencia[color_secundario]' => $estilo['color_secundario'],
        ];

        foreach ($estilo['vitrina'] as $campo => $valor) {
            if ($campo === 'tipografia' && ! in_array(FuncionPlan::TipografiasExtra, $funciones, true)) {
                continue;
            }
            $campos["apariencia[vitrina][{$campo}]"] = $valor;
        }

        return $campos;
    }
}
