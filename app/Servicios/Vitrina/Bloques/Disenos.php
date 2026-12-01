<?php

namespace App\Servicios\Vitrina\Bloques;

/**
 * Diseños prediseñados para empezar con un clic. Solo dicen qué secciones y
 * con qué ajustes; el normalizador completa lo demás con sus valores por
 * defecto. Los textos son de ejemplo: el comercio los cambia en el editor.
 */
final class Disenos
{
    /** @return array<string, array{nombre: string, descripcion: string, bloques: list<array{tipo: string, ajustes?: array<string, mixed>}>}> */
    public static function todos(): array
    {
        return [
            'impacto' => [
                'nombre' => 'Impacto',
                'descripcion' => 'Portada a pantalla completa, cinta en movimiento y testimonios. Para marcas con buenas fotos.',
                'bloques' => [
                    ['tipo' => 'portada', 'ajustes' => ['altura' => 'completa', 'alineacion' => 'centro', 'antetitulo' => 'Colección nueva', 'titulo' => 'Diseñado para destacar', 'boton2_texto' => 'Conocer la marca', 'boton2_enlace' => 'inicio']],
                    ['tipo' => 'cinta'],
                    ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Lo más vendido', 'origen' => 'destacados', 'disposicion' => 'carrusel']],
                    ['tipo' => 'imagen_texto', 'ajustes' => ['posicion' => 'izquierda']],
                    ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Recién llegados', 'origen' => 'novedades', 'cantidad' => 4]],
                    ['tipo' => 'testimonios'],
                    ['tipo' => 'ventajas', 'ajustes' => ['estilo' => 'franja', 'esquema' => 'blanco']],
                ],
            ],
            'catalogo' => [
                'nombre' => 'Catálogo',
                'descripcion' => 'Carrusel, categorías en círculos y ofertas. Para tiendas con muchos productos.',
                'bloques' => [
                    ['tipo' => 'carrusel'],
                    ['tipo' => 'categorias', 'ajustes' => ['estilo' => 'circulos', 'titulo' => 'Explore nuestras categorías']],
                    ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Ofertas de la semana', 'origen' => 'ofertas', 'esquema' => 'tenue']],
                    ['tipo' => 'promocion'],
                    ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Lo más nuevo', 'origen' => 'novedades', 'cantidad' => 8]],
                    ['tipo' => 'ventajas'],
                    ['tipo' => 'preguntas'],
                ],
            ],
            'artesanal' => [
                'nombre' => 'Artesanal',
                'descripcion' => 'Historia, galería y llamado a WhatsApp. Para productos hechos a mano y marcas personales.',
                'bloques' => [
                    ['tipo' => 'portada', 'ajustes' => ['ancho' => 'caja', 'altura' => 'alta', 'antetitulo' => 'Hecho a mano en Guatemala', 'titulo' => 'Piezas con historia']],
                    ['tipo' => 'texto', 'ajustes' => ['tamano' => 'grande', 'titulo' => 'Cada pieza es única', 'texto' => 'Trabajamos con artesanos de nuestra comunidad. Lo que compra aquí lleva tiempo, cuidado y tradición.']],
                    ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Nuestra colección', 'origen' => 'novedades', 'columnas' => '3', 'cantidad' => 6]],
                    ['tipo' => 'galeria'],
                    ['tipo' => 'imagen_texto', 'ajustes' => ['posicion' => 'derecha', 'esquema' => 'claro']],
                    ['tipo' => 'contacto'],
                ],
            ],
        ];
    }

    /**
     * Las secciones del diseño, ya normalizadas y con ids nuevos.
     *
     * @return list<array<string, mixed>>
     */
    public static function bloques(string $clave): array
    {
        $diseno = self::todos()[$clave] ?? null;

        if ($diseno === null) {
            return [];
        }

        return (new NormalizadorBloques(0))->bloques(array_map(
            fn (array $b) => ['tipo' => $b['tipo'], 'ajustes' => $b['ajustes'] ?? []],
            $diseno['bloques'],
        ));
    }
}
