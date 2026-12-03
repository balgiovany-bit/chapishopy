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
                'descripcion' => 'Portada alta, cinta en movimiento y reseñas. Para marcas con buenas fotos.',
                'bloques' => [
                    ['tipo' => 'portada', 'ajustes' => ['altura' => 'alta', 'alineacion' => 'centro', 'antetitulo' => 'Colección nueva', 'titulo' => 'Diseñado para destacar', 'boton2_texto' => 'Conocer la marca', 'boton2_enlace' => 'inicio']],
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
     * Diseños para páginas secundarias (03/12/2026). Las claves no se repiten
     * con las de todos(): bloques() busca en las dos listas.
     *
     * @return array<string, array{nombre: string, descripcion: string, bloques: list<array{tipo: string, ajustes?: array<string, mixed>}>}>
     */
    public static function paginas(): array
    {
        return [
            'nosotros' => [
                'nombre' => 'Sobre nosotros',
                'descripcion' => 'Su historia con foto, cifras que dan confianza, reseñas y una invitación final.',
                'bloques' => [
                    ['tipo' => 'portada', 'ajustes' => ['estilo' => 'revista', 'altura' => 'baja', 'mostrar_logo' => false, 'antetitulo' => 'Quiénes somos', 'titulo' => 'Nuestra historia', 'subtitulo' => 'Cómo empezamos, qué nos mueve y por qué hacemos lo que hacemos.', 'boton_texto' => '']],
                    ['tipo' => 'imagen_texto', 'ajustes' => ['antetitulo' => 'Desde el principio', 'titulo' => 'Empezamos en la cocina de casa', 'esquema' => 'claro']],
                    ['tipo' => 'cifras', 'ajustes' => ['titulo' => 'En números', 'forma' => 'onda']],
                    ['tipo' => 'testimonios', 'ajustes' => ['esquema' => 'claro']],
                    ['tipo' => 'llamada', 'ajustes' => ['estilo' => 'tarjeta', 'titulo' => 'Conozca lo que hacemos', 'texto' => 'Cada producto lleva un poco de nuestra historia.']],
                ],
            ],
            'como_comprar' => [
                'nombre' => 'Cómo comprar',
                'descripcion' => 'Los pasos de una compra, las dudas frecuentes y un botón para escribirle.',
                'bloques' => [
                    ['tipo' => 'texto', 'ajustes' => ['antetitulo' => 'Guía de compra', 'titulo' => 'Comprar aquí es fácil y seguro', 'texto' => 'Le explicamos en pocos pasos cómo hacer su pedido, pagarlo y recibirlo.', 'textura' => 'resplandor']],
                    ['tipo' => 'pasos', 'ajustes' => ['estilo' => 'linea', 'esquema' => 'blanco']],
                    ['tipo' => 'ventajas', 'ajustes' => ['estilo' => 'franja', 'esquema' => 'tenue']],
                    ['tipo' => 'preguntas'],
                    ['tipo' => 'contacto'],
                ],
            ],
            'promocion_pagina' => [
                'nombre' => 'Promoción',
                'descripcion' => 'Una página para una temporada: portada llamativa, cuenta regresiva y los productos en oferta.',
                'bloques' => [
                    ['tipo' => 'portada', 'ajustes' => ['estilo' => 'degradado', 'altura' => 'media', 'antetitulo' => 'Solo esta temporada', 'titulo' => 'Precios especiales', 'boton_texto' => 'Ver ofertas', 'boton_enlace' => 'catalogo']],
                    ['tipo' => 'cinta', 'ajustes' => ['textos' => [['texto' => 'Ofertas por tiempo limitado'], ['texto' => 'Envío a todo el país'], ['texto' => 'Hasta agotar existencias']]]],
                    ['tipo' => 'promocion', 'ajustes' => ['forma' => 'diagonal']],
                    ['tipo' => 'productos', 'ajustes' => ['titulo' => 'En oferta', 'origen' => 'ofertas', 'cantidad' => 8]],
                    ['tipo' => 'llamada', 'ajustes' => ['estilo' => 'banda', 'titulo' => '¡No se quede sin el suyo!', 'texto' => 'Las existencias son limitadas.', 'boton_texto' => 'Ir al catálogo']],
                ],
            ],
            'contacto_pagina' => [
                'nombre' => 'Contacto',
                'descripcion' => 'Cómo y cuándo atenderle, preguntas frecuentes y el botón de WhatsApp.',
                'bloques' => [
                    ['tipo' => 'texto', 'ajustes' => ['antetitulo' => 'Contacto', 'titulo' => 'Estamos para ayudarle', 'texto' => 'Escríbanos por WhatsApp o visítenos en nuestro horario de atención.', 'textura' => 'puntos', 'esquema' => 'tenue']],
                    ['tipo' => 'ventajas', 'ajustes' => ['estilo' => 'tarjetas', 'elementos' => [
                        ['icono' => 'telefono', 'titulo' => 'Atención por WhatsApp', 'texto' => 'Respondemos en minutos en horario de atención.'],
                        ['icono' => 'reloj', 'titulo' => 'Horario', 'texto' => 'Lunes a sábado, de 8:00 a 18:00.'],
                        ['icono' => 'tienda', 'titulo' => 'Visítenos', 'texto' => 'Escriba aquí la dirección de su tienda.'],
                    ]]],
                    ['tipo' => 'preguntas', 'ajustes' => ['esquema' => 'blanco']],
                    ['tipo' => 'contacto', 'ajustes' => ['forma' => 'recuadro']],
                ],
            ],
        ];
    }

    /**
     * Los diseños que ofrece el editor: los de inicio o los de página secundaria.
     *
     * @return array<string, array{nombre: string, descripcion: string, bloques: list<array{tipo: string, ajustes?: array<string, mixed>}>}>
     */
    public static function para(bool $paginaSecundaria): array
    {
        return $paginaSecundaria ? self::paginas() : self::todos();
    }

    /**
     * Las secciones del diseño, ya normalizadas y con ids nuevos.
     *
     * @return list<array<string, mixed>>
     */
    public static function bloques(string $clave): array
    {
        $diseno = self::todos()[$clave] ?? self::paginas()[$clave] ?? null;

        if ($diseno === null) {
            return [];
        }

        return (new NormalizadorBloques(0))->bloques(array_map(
            fn (array $b) => ['tipo' => $b['tipo'], 'ajustes' => $b['ajustes'] ?? []],
            $diseno['bloques'],
        ));
    }
}
