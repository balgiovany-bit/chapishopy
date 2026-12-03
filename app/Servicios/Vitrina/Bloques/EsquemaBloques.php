<?php

namespace App\Servicios\Vitrina\Bloques;

/**
 * Tipos de sección del editor de la tienda y los campos de cada uno.
 *
 * De este esquema salen dos cosas: la normalización del servidor
 * (NormalizadorBloques) y el formulario del editor, que lo recibe como JSON.
 * Un tipo o un campo que no esté aquí no existe: lo que llegue de más se
 * descarta y lo que falte toma su valor por defecto.
 *
 * Tipos de campo: texto (una línea), parrafo (con saltos de línea), opcion,
 * bandera, numero, imagen, enlace, icono, categoria, productos, fecha, esquema
 * (colores de la sección) y lista (elementos repetibles con sus propios campos).
 */
final class EsquemaBloques
{
    public const MAXIMO_BLOQUES = 30;

    /** Sin la función «secciones avanzadas», el plan muestra solo estas y hasta este número. */
    public const MAXIMO_BLOQUES_PLAN_BASICO = 6;

    public const ESQUEMAS = [
        'claro' => 'Fondo de la tienda',
        'blanco' => 'Blanco',
        'tenue' => 'Tinte de su color',
        'color' => 'Su color principal',
        'acento' => 'Su color de acento',
        'oscuro' => 'Oscuro',
    ];

    /** Íconos que el comercio puede elegir; todos existen en <x-icono>. */
    public const ICONOS = [
        'camion' => 'Envío',
        'escudo' => 'Seguridad',
        'tarjeta' => 'Pago',
        'documento' => 'Factura',
        'tienda' => 'Tienda',
        'reloj' => 'Tiempo',
        'telefono' => 'Atención',
        'destellos' => 'Calidad',
        'check-circulo' => 'Garantía',
        'bolsa' => 'Compra',
        'estrella' => 'Estrella',
        'corazon' => 'Corazón',
        'regalo' => 'Regalo',
        'hoja' => 'Natural',
        'mundo' => 'Mundo',
        'etiqueta' => 'Precio',
    ];

    private const ALINEACION = ['izquierda' => 'Izquierda', 'centro' => 'Centro'];

    // En medio por defecto: abajo dejaba media portada vacía en pantallas grandes.
    private const VERTICAL = ['centro' => 'En medio', 'abajo' => 'Abajo', 'arriba' => 'Arriba'];

    // «fondo» es la portada de siempre: una guardada antes del 03/12/2026 no cambia.
    private const ESTILO_PORTADA = [
        'fondo' => 'Imagen de fondo',
        'dividida' => 'Dividida: texto a un lado, imagen al otro',
        'tarjeta' => 'Texto en una tarjeta sobre la imagen',
        'degradado' => 'Degradado de sus colores con la imagen flotando',
        'enmarcada' => 'Imagen enmarcada con título grande',
        'revista' => 'Revista: título enorme y la imagen en franja',
    ];

    // Estilos comunes de sección (03/12/2026). Lo guardado antes queda «liso» y «recta».
    private const TEXTURA = [
        'liso' => 'Liso',
        'degradado' => 'Degradado suave de sus colores',
        'resplandor' => 'Resplandor de luz en las esquinas',
        'puntos' => 'Puntos finos',
        'rayas' => 'Rayas diagonales',
    ];

    private const FORMA = [
        'recta' => 'Recta',
        'onda' => 'Onda',
        'curva' => 'Curva',
        'diagonal' => 'Diagonal',
        'recuadro' => 'Recuadro redondeado',
    ];

    /** La portada tiene sus propios estilos y la cinta es demasiado delgada para una forma. */
    private const SIN_ESTILOS_COMUNES = ['portada', 'cinta'];

    // La portada nace mediana: una alta empuja los productos fuera de la pantalla del teléfono.
    private const ALTURA = ['baja' => 'Baja', 'media' => 'Mediana', 'alta' => 'Alta', 'completa' => 'Pantalla completa'];

    /** @return array<string, array<string, mixed>> */
    public static function tipos(): array
    {
        $tipos = self::definiciones();

        foreach ($tipos as $clave => $tipo) {
            if (isset($tipo['campos']['esquema']) && ! in_array($clave, self::SIN_ESTILOS_COMUNES, true)) {
                $tipos[$clave]['campos'] += [
                    'textura' => ['tipo' => 'opcion', 'etiqueta' => 'Textura del fondo', 'opciones' => self::TEXTURA, 'defecto' => 'liso'],
                    'forma' => ['tipo' => 'opcion', 'etiqueta' => 'Borde de abajo', 'opciones' => self::FORMA, 'defecto' => 'recta'],
                ];
            }
        }

        return $tipos;
    }

    /** @return array<string, array<string, mixed>> */
    private static function definiciones(): array
    {
        return [
            'portada' => [
                'nombre' => 'Portada con imagen',
                'descripcion' => 'Imagen grande con título y botones. Es lo primero que ve el comprador.',
                'icono' => 'foto',
                'avanzado' => false,
                'campos' => [
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo de la portada', 'opciones' => self::ESTILO_PORTADA, 'defecto' => 'fondo'],
                    'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Imagen', 'ayuda' => 'Horizontal, de 1600 px de ancho o más.'],
                    'mostrar_logo' => ['tipo' => 'bandera', 'etiqueta' => 'Mostrar el logo de la tienda en grande', 'defecto' => true],
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40, 'defecto' => 'Nueva colección'],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 90, 'defecto' => 'Bienvenido a nuestra tienda'],
                    'subtitulo' => ['tipo' => 'parrafo', 'etiqueta' => 'Descripción', 'max' => 240, 'defecto' => 'Productos elegidos con cariño, con envío a todo Guatemala.'],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30, 'defecto' => 'Ver productos'],
                    'boton_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El botón lleva a', 'defecto' => 'catalogo'],
                    'boton2_texto' => ['tipo' => 'texto', 'etiqueta' => 'Segundo botón (opcional)', 'max' => 30],
                    'boton2_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El segundo botón lleva a'],
                    'alineacion' => ['tipo' => 'opcion', 'etiqueta' => 'Texto a la izquierda o al centro', 'opciones' => self::ALINEACION],
                    'vertical' => ['tipo' => 'opcion', 'etiqueta' => 'Altura del texto', 'opciones' => self::VERTICAL, 'defecto' => 'centro'],
                    'altura' => ['tipo' => 'opcion', 'etiqueta' => 'Altura', 'opciones' => self::ALTURA, 'defecto' => 'media'],
                    'ancho' => ['tipo' => 'opcion', 'etiqueta' => 'Ancho', 'opciones' => ['completo' => 'De borde a borde', 'caja' => 'En recuadro']],
                    'oscurecer' => ['tipo' => 'numero', 'etiqueta' => 'Oscurecer la imagen', 'min' => 0, 'max' => 80, 'paso' => 10, 'defecto' => 40, 'unidad' => '%'],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores sin imagen', 'defecto' => 'color'],
                ],
            ],
            'carrusel' => [
                'nombre' => 'Carrusel de imágenes',
                'descripcion' => 'Varias portadas que pasan solas: ideal para promociones y temporadas.',
                'icono' => 'capas',
                'avanzado' => true,
                'campos' => [
                    'diapositivas' => [
                        'tipo' => 'lista', 'etiqueta' => 'Diapositivas', 'elemento' => 'Diapositiva', 'min' => 1, 'max' => 5,
                        'campos' => [
                            'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Imagen'],
                            'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40],
                            'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 90, 'defecto' => 'Temporada nueva'],
                            'subtitulo' => ['tipo' => 'texto', 'etiqueta' => 'Descripción', 'max' => 160],
                            'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30, 'defecto' => 'Comprar ahora'],
                            'boton_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El botón lleva a', 'defecto' => 'catalogo'],
                        ],
                        'defecto' => [
                            ['titulo' => 'Temporada nueva', 'subtitulo' => 'Descubra lo último que llegó a la tienda.'],
                            ['titulo' => 'Hecho en Guatemala', 'subtitulo' => 'Calidad que se nota en cada detalle.', 'boton_texto' => 'Conocer más'],
                        ],
                    ],
                    'alineacion' => ['tipo' => 'opcion', 'etiqueta' => 'Texto a la izquierda o al centro', 'opciones' => self::ALINEACION],
                    'vertical' => ['tipo' => 'opcion', 'etiqueta' => 'Altura del texto', 'opciones' => self::VERTICAL, 'defecto' => 'centro'],
                    'altura' => ['tipo' => 'opcion', 'etiqueta' => 'Altura', 'opciones' => self::ALTURA, 'defecto' => 'media'],
                    'oscurecer' => ['tipo' => 'numero', 'etiqueta' => 'Oscurecer las imágenes', 'min' => 0, 'max' => 80, 'paso' => 10, 'defecto' => 40, 'unidad' => '%'],
                    'automatico' => ['tipo' => 'bandera', 'etiqueta' => 'Pasar solas', 'defecto' => true],
                    'segundos' => ['tipo' => 'numero', 'etiqueta' => 'Segundos por diapositiva', 'min' => 3, 'max' => 10, 'paso' => 1, 'defecto' => 5, 'unidad' => ' s'],
                ],
            ],
            'productos' => [
                'nombre' => 'Productos',
                'descripcion' => 'Destacados, lo más nuevo, ofertas, una categoría o los que usted elija.',
                'icono' => 'bolsa',
                'avanzado' => false,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80, 'defecto' => 'Productos destacados'],
                    'subtitulo' => ['tipo' => 'texto', 'etiqueta' => 'Descripción', 'max' => 160],
                    'origen' => ['tipo' => 'opcion', 'etiqueta' => 'Qué productos mostrar', 'opciones' => [
                        'destacados' => 'Los destacados',
                        'novedades' => 'Lo más nuevo',
                        'ofertas' => 'Los que están en oferta',
                        'categoria' => 'Los de una categoría',
                        'elegidos' => 'Elegidos por usted',
                    ]],
                    'categoria' => ['tipo' => 'categoria', 'etiqueta' => 'Categoría', 'si' => ['origen' => 'categoria']],
                    'productos' => ['tipo' => 'productos', 'etiqueta' => 'Productos', 'max' => 12, 'si' => ['origen' => 'elegidos']],
                    'cantidad' => ['tipo' => 'numero', 'etiqueta' => 'Cuántos mostrar', 'min' => 2, 'max' => 12, 'paso' => 1, 'defecto' => 8],
                    // La clave sigue siendo «columnas» para no romper lo guardado: el tamaño se elige por cuántas caben en una fila.
                    'columnas' => ['tipo' => 'opcion', 'etiqueta' => 'Tamaño de las tarjetas', 'defecto' => '4', 'opciones' => [
                        '6' => 'Muy pequeñas (6 por fila)',
                        '5' => 'Pequeñas (5 por fila)',
                        '4' => 'Medianas (4 por fila)',
                        '3' => 'Grandes (3 por fila)',
                        '2' => 'Muy grandes (2 por fila)',
                    ]],
                    'disposicion' => ['tipo' => 'opcion', 'etiqueta' => 'Presentación', 'opciones' => ['rejilla' => 'Cuadrícula', 'carrusel' => 'Carrusel deslizable']],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del enlace «ver todo»', 'max' => 30, 'defecto' => 'Ver todo'],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            'categorias' => [
                'nombre' => 'Categorías',
                'descripcion' => 'Accesos a sus categorías, con su imagen.',
                'icono' => 'etiqueta',
                'avanzado' => false,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80, 'defecto' => 'Comprar por categoría'],
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo', 'opciones' => ['tarjetas' => 'Tarjetas con imagen', 'circulos' => 'Círculos', 'botones' => 'Botones']],
                    'cantidad' => ['tipo' => 'numero', 'etiqueta' => 'Cuántas mostrar', 'min' => 2, 'max' => 12, 'paso' => 1, 'defecto' => 6],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            'imagen_texto' => [
                'nombre' => 'Imagen con texto',
                'descripcion' => 'Cuente su historia o presente un producto junto a una foto.',
                'icono' => 'foto',
                'avanzado' => false,
                'campos' => [
                    'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Imagen'],
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40, 'defecto' => 'Nuestra historia'],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 90, 'defecto' => 'Hecho a mano, pensado para usted'],
                    'texto' => ['tipo' => 'parrafo', 'etiqueta' => 'Texto', 'max' => 800, 'defecto' => 'Cuente aquí quiénes son, cómo trabajan y qué hace especiales a sus productos.'],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30],
                    'boton_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El botón lleva a'],
                    'posicion' => ['tipo' => 'opcion', 'etiqueta' => 'Imagen', 'opciones' => ['izquierda' => 'A la izquierda', 'derecha' => 'A la derecha']],
                    'proporcion' => ['tipo' => 'opcion', 'etiqueta' => 'Forma de la imagen', 'opciones' => ['vertical' => 'Vertical', 'cuadrada' => 'Cuadrada', 'horizontal' => 'Horizontal']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'tenue'],
                ],
            ],
            'texto' => [
                'nombre' => 'Texto destacado',
                'descripcion' => 'Un mensaje grande y claro, con botón opcional.',
                'icono' => 'documento',
                'avanzado' => false,
                'campos' => [
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 120, 'defecto' => 'Calidad que se siente'],
                    'texto' => ['tipo' => 'parrafo', 'etiqueta' => 'Texto', 'max' => 1200, 'defecto' => 'Escriba un mensaje para sus compradores.'],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30],
                    'boton_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El botón lleva a'],
                    'alineacion' => ['tipo' => 'opcion', 'etiqueta' => 'Alineación', 'opciones' => ['centro' => 'Centro', 'izquierda' => 'Izquierda']],
                    'tamano' => ['tipo' => 'opcion', 'etiqueta' => 'Tamaño del título', 'opciones' => ['normal' => 'Normal', 'grande' => 'Grande']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            'ventajas' => [
                'nombre' => 'Íconos con texto',
                'descripcion' => 'Envíos, garantía, pagos: lo que da confianza para comprar.',
                'icono' => 'check-circulo',
                'avanzado' => false,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título (opcional)', 'max' => 80],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Elementos', 'elemento' => 'Elemento', 'min' => 1, 'max' => 6,
                        'campos' => [
                            'icono' => ['tipo' => 'icono', 'etiqueta' => 'Ícono'],
                            'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 50, 'defecto' => 'Envíos a todo el país'],
                            'texto' => ['tipo' => 'texto', 'etiqueta' => 'Detalle', 'max' => 140],
                        ],
                        'defecto' => [
                            ['icono' => 'camion', 'titulo' => 'Envíos a todo el país', 'texto' => 'Recíbalo en la puerta de su casa.'],
                            ['icono' => 'escudo', 'titulo' => 'Compra segura', 'texto' => 'Sus datos de pago nunca pasan por la tienda.'],
                            ['icono' => 'documento', 'titulo' => 'Factura electrónica', 'texto' => 'Con su NIT o como consumidor final.'],
                        ],
                    ],
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo', 'opciones' => ['tarjetas' => 'Tarjetas', 'sencillo' => 'Sencillo', 'franja' => 'Franja compacta']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            // La clave interna sigue siendo «testimonios» para no romper las tiendas guardadas; el dueño ve «Reseñas».
            'testimonios' => [
                'nombre' => 'Reseñas',
                'descripcion' => 'Lo que dicen sus clientes, con estrellas.',
                'icono' => 'comillas',
                'avanzado' => true,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80, 'defecto' => 'Lo que dicen nuestros clientes'],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Reseñas', 'elemento' => 'Reseña', 'min' => 1, 'max' => 6,
                        'campos' => [
                            'texto' => ['tipo' => 'parrafo', 'etiqueta' => 'Reseña', 'max' => 400, 'defecto' => 'Excelente atención y el producto llegó rapidísimo.'],
                            'nombre' => ['tipo' => 'texto', 'etiqueta' => 'Nombre', 'max' => 60, 'defecto' => 'Cliente feliz'],
                            'detalle' => ['tipo' => 'texto', 'etiqueta' => 'Detalle (ciudad, producto)', 'max' => 60],
                            'estrellas' => ['tipo' => 'numero', 'etiqueta' => 'Estrellas', 'min' => 1, 'max' => 5, 'paso' => 1, 'defecto' => 5],
                        ],
                        'defecto' => [
                            ['texto' => 'Excelente atención y el producto llegó rapidísimo. ¡Volveré a comprar!', 'nombre' => 'María José', 'detalle' => 'Ciudad de Guatemala'],
                            ['texto' => 'La calidad es mejor de lo que esperaba. Se nota el cuidado en cada detalle.', 'nombre' => 'Carlos', 'detalle' => 'Quetzaltenango'],
                            ['texto' => 'Fácil de comprar y me llegó la factura al correo. Muy recomendados.', 'nombre' => 'Andrea', 'detalle' => 'Antigua Guatemala'],
                        ],
                    ],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'tenue'],
                ],
            ],
            'preguntas' => [
                'nombre' => 'Preguntas frecuentes',
                'descripcion' => 'Respuestas que se abren y se cierran: envíos, cambios, pagos.',
                'icono' => 'pregunta',
                'avanzado' => true,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80, 'defecto' => 'Preguntas frecuentes'],
                    'subtitulo' => ['tipo' => 'texto', 'etiqueta' => 'Descripción', 'max' => 160],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Preguntas', 'elemento' => 'Pregunta', 'min' => 1, 'max' => 12,
                        'campos' => [
                            'pregunta' => ['tipo' => 'texto', 'etiqueta' => 'Pregunta', 'max' => 160, 'defecto' => '¿Hacen envíos?'],
                            'respuesta' => ['tipo' => 'parrafo', 'etiqueta' => 'Respuesta', 'max' => 1000, 'defecto' => 'Sí, a todo el país.'],
                        ],
                        'defecto' => [
                            ['pregunta' => '¿Hacen envíos a todo el país?', 'respuesta' => 'Sí. El costo y el tiempo de entrega se calculan al finalizar la compra según su municipio.'],
                            ['pregunta' => '¿Cómo puedo pagar?', 'respuesta' => 'Con tarjeta, por transferencia o contra entrega, según lo que tenga habilitado la tienda.'],
                            ['pregunta' => '¿Me dan factura?', 'respuesta' => 'Sí, factura electrónica con su NIT o como consumidor final.'],
                        ],
                    ],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            'galeria' => [
                'nombre' => 'Galería',
                'descripcion' => 'Un mosaico de fotos, cada una con su enlace opcional.',
                'icono' => 'tablero',
                'avanzado' => true,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título (opcional)', 'max' => 80],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Fotos', 'elemento' => 'Foto', 'min' => 1, 'max' => 8,
                        'campos' => [
                            'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Imagen'],
                            'texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto sobre la foto', 'max' => 60],
                            'enlace' => ['tipo' => 'enlace', 'etiqueta' => 'Al tocarla lleva a'],
                        ],
                        'defecto' => [['texto' => 'Colección'], ['texto' => 'Novedades'], ['texto' => 'Ofertas']],
                    ],
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo', 'opciones' => ['mosaico' => 'Mosaico', 'rejilla' => 'Cuadrícula pareja']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            'promocion' => [
                'nombre' => 'Promoción con cuenta regresiva',
                'descripcion' => 'Una oferta que vence: el reloj corre y anima a comprar ya.',
                'icono' => 'megafono',
                'avanzado' => true,
                'campos' => [
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40, 'defecto' => 'Solo por pocos días'],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 90, 'defecto' => '¡Oferta por tiempo limitado!'],
                    'texto' => ['tipo' => 'parrafo', 'etiqueta' => 'Texto', 'max' => 300, 'defecto' => 'Aproveche los precios especiales antes de que termine la promoción.'],
                    'fecha_fin' => ['tipo' => 'fecha', 'etiqueta' => 'Termina (hora de Guatemala)', 'ayuda' => 'Al llegar la fecha, la cuenta regresiva desaparece.'],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30, 'defecto' => 'Ver ofertas'],
                    'boton_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El botón lleva a', 'defecto' => 'catalogo'],
                    'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Imagen (opcional)'],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'oscuro'],
                ],
            ],
            'cinta' => [
                'nombre' => 'Cinta en movimiento',
                'descripcion' => 'Frases que se desplazan de lado a lado. Llama la atención sin ocupar espacio.',
                'icono' => 'destellos',
                'avanzado' => true,
                'campos' => [
                    'textos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Frases', 'elemento' => 'Frase', 'min' => 1, 'max' => 6,
                        'campos' => ['texto' => ['tipo' => 'texto', 'etiqueta' => 'Frase', 'max' => 60, 'defecto' => 'Envío gratis desde Q300']],
                        'defecto' => [['texto' => 'Envío gratis desde Q300'], ['texto' => 'Hecho en Guatemala'], ['texto' => 'Factura electrónica']],
                    ],
                    'velocidad' => ['tipo' => 'opcion', 'etiqueta' => 'Velocidad', 'opciones' => ['normal' => 'Normal', 'lenta' => 'Lenta', 'rapida' => 'Rápida']],
                    'tamano' => ['tipo' => 'opcion', 'etiqueta' => 'Tamaño', 'opciones' => ['normal' => 'Normal', 'grande' => 'Grande']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'oscuro'],
                ],
            ],
            'logos' => [
                'nombre' => 'Logos',
                'descripcion' => 'Marcas que vende, aliados o medios donde ha salido.',
                'icono' => 'tienda',
                'avanzado' => true,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título (opcional)', 'max' => 80, 'defecto' => 'Marcas que nos acompañan'],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Logos', 'elemento' => 'Logo', 'min' => 1, 'max' => 12,
                        'campos' => [
                            'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Logo'],
                            'nombre' => ['tipo' => 'texto', 'etiqueta' => 'Nombre', 'max' => 60, 'defecto' => 'Marca'],
                            'enlace' => ['tipo' => 'enlace', 'etiqueta' => 'Al tocarlo lleva a'],
                        ],
                        'defecto' => [['nombre' => 'Marca uno'], ['nombre' => 'Marca dos'], ['nombre' => 'Marca tres'], ['nombre' => 'Marca cuatro']],
                    ],
                    'grises' => ['tipo' => 'bandera', 'etiqueta' => 'En gris hasta pasar el puntero', 'defecto' => true],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'blanco'],
                ],
            ],
            'contacto' => [
                'nombre' => 'Llamado a WhatsApp',
                'descripcion' => 'Una invitación a escribirle por WhatsApp, con el mensaje listo.',
                'icono' => 'whatsapp',
                'avanzado' => true,
                'redes' => true,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 90, 'defecto' => '¿Tiene alguna duda?'],
                    'texto' => ['tipo' => 'parrafo', 'etiqueta' => 'Texto', 'max' => 300, 'defecto' => 'Escríbanos y le ayudamos a elegir. Respondemos en minutos.'],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30, 'defecto' => 'Escribir por WhatsApp'],
                    'mensaje' => ['tipo' => 'texto', 'etiqueta' => 'Mensaje que llega escrito', 'max' => 160, 'defecto' => 'Hola, tengo una consulta.'],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'color'],
                ],
            ],
            // Secciones nuevas del 03/12/2026: cifras, pasos y banda de llamada a la acción.
            'cifras' => [
                'nombre' => 'Cifras destacadas',
                'descripcion' => 'Números grandes que dan confianza: clientes, años, envíos.',
                'icono' => 'estrella',
                'avanzado' => true,
                'campos' => [
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título (opcional)', 'max' => 80],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Cifras', 'elemento' => 'Cifra', 'min' => 1, 'max' => 4,
                        'campos' => [
                            'numero' => ['tipo' => 'texto', 'etiqueta' => 'Cifra', 'max' => 14, 'defecto' => '+1,000'],
                            'texto' => ['tipo' => 'texto', 'etiqueta' => 'Qué cuenta', 'max' => 60, 'defecto' => 'Clientes felices'],
                        ],
                        'defecto' => [
                            ['numero' => '+1,000', 'texto' => 'Clientes felices'],
                            ['numero' => '22', 'texto' => 'Departamentos con envío'],
                            ['numero' => '4.9 ★', 'texto' => 'Calificación promedio'],
                        ],
                    ],
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo', 'opciones' => ['grandes' => 'Números grandes', 'tarjetas' => 'En tarjetas', 'divididas' => 'Separadas por líneas']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores', 'defecto' => 'color'],
                ],
            ],
            'pasos' => [
                'nombre' => 'Pasos',
                'descripcion' => 'Cómo comprar, cómo funciona un servicio o cómo se hace un producto, paso a paso.',
                'icono' => 'check-circulo',
                'avanzado' => true,
                'campos' => [
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80, 'defecto' => 'Comprar es muy fácil'],
                    'subtitulo' => ['tipo' => 'texto', 'etiqueta' => 'Descripción', 'max' => 160],
                    'elementos' => [
                        'tipo' => 'lista', 'etiqueta' => 'Pasos', 'elemento' => 'Paso', 'min' => 2, 'max' => 5,
                        'campos' => [
                            'icono' => ['tipo' => 'icono', 'etiqueta' => 'Ícono'],
                            'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 50, 'defecto' => 'Elija'],
                            'texto' => ['tipo' => 'texto', 'etiqueta' => 'Detalle', 'max' => 160],
                        ],
                        'defecto' => [
                            ['icono' => 'bolsa', 'titulo' => 'Elija sus productos', 'texto' => 'Agréguelos al carrito con la talla o el color que quiera.'],
                            ['icono' => 'tarjeta', 'titulo' => 'Pague como prefiera', 'texto' => 'Tarjeta, transferencia o contra entrega.'],
                            ['icono' => 'camion', 'titulo' => 'Reciba en su casa', 'texto' => 'Le avisamos por correo cuando va en camino.'],
                        ],
                    ],
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo', 'opciones' => ['linea' => 'Unidos por una línea', 'tarjetas' => 'En tarjetas numeradas']],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores'],
                ],
            ],
            'llamada' => [
                'nombre' => 'Banda de llamada a la acción',
                'descripcion' => 'Una invitación fuerte con uno o dos botones: suscribirse, ver ofertas, escribir.',
                'icono' => 'megafono',
                'avanzado' => true,
                'campos' => [
                    'estilo' => ['tipo' => 'opcion', 'etiqueta' => 'Estilo', 'opciones' => ['banda' => 'Banda de borde a borde', 'tarjeta' => 'Tarjeta con degradado', 'imagen' => 'Con imagen al lado']],
                    'imagen' => ['tipo' => 'imagen', 'etiqueta' => 'Imagen (para el estilo «Con imagen al lado»)'],
                    'antetitulo' => ['tipo' => 'texto', 'etiqueta' => 'Texto pequeño arriba', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 90, 'defecto' => '¿Listo para estrenar?'],
                    'texto' => ['tipo' => 'parrafo', 'etiqueta' => 'Texto', 'max' => 300, 'defecto' => 'Descubra lo nuevo de la temporada antes de que se agote.'],
                    'boton_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón', 'max' => 30, 'defecto' => 'Ver productos'],
                    'boton_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El botón lleva a', 'defecto' => 'catalogo'],
                    'boton2_texto' => ['tipo' => 'texto', 'etiqueta' => 'Segundo botón (opcional)', 'max' => 30],
                    'boton2_enlace' => ['tipo' => 'enlace', 'etiqueta' => 'El segundo botón lleva a'],
                    'esquema' => ['tipo' => 'esquema', 'etiqueta' => 'Colores (la «Tarjeta» usa siempre los de su marca)', 'defecto' => 'acento'],
                ],
            ],
            'espacio' => [
                'nombre' => 'Separador',
                'descripcion' => 'Aire entre secciones, con línea opcional.',
                'icono' => 'menos',
                'avanzado' => false,
                'campos' => [
                    'altura' => ['tipo' => 'opcion', 'etiqueta' => 'Altura', 'opciones' => ['medio' => 'Mediana', 'chico' => 'Pequeña', 'grande' => 'Grande']],
                    'linea' => ['tipo' => 'bandera', 'etiqueta' => 'Con línea', 'defecto' => false],
                ],
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function tipo(string $tipo): ?array
    {
        return self::tipos()[$tipo] ?? null;
    }

    public static function existe(string $tipo): bool
    {
        return array_key_exists($tipo, self::tipos());
    }

    /**
     * Ajustes por defecto de un tipo, ya normalizados.
     *
     * @return array<string, mixed>
     */
    public static function ajustesPorDefecto(string $tipo): array
    {
        return (new NormalizadorBloques(0))->ajustes($tipo, []);
    }
}
