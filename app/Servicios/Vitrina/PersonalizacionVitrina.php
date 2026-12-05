<?php

namespace App\Servicios\Vitrina;

use App\Enums\FuncionPlan;
use App\Enums\PlantillaVitrina;
use App\Servicios\Vitrina\Bloques\Bloque;

/**
 * Personalización de la vitrina que no merece columna: tipografía, esquinas,
 * fondo, portada, secciones, ventajas, tarjetas, ficha de producto, pie y redes. Se guarda como
 * JSON en tienda_configuraciones (clave vitrina_personalizacion), que lleva
 * ámbito de tienda.
 *
 * Todo valor de elección sale de una lista blanca y se vuelve a validar al
 * leerlo: un dato raro en la base cae al valor por defecto. Los textos libres
 * se imprimen siempre escapados; las URL de redes son https y del sitio de
 * cada red. Nada de lo que escribe el comercio llega a la página como código.
 */
final class PersonalizacionVitrina
{
    public const CLAVE = 'vitrina_personalizacion';

    /** Opciones de elección única: valor => etiqueta. La primera es la de por defecto. */
    public const OPCIONES = [
        'tipografia' => [
            'plantilla' => 'Según la plantilla',
            'moderna' => 'Moderna',
            'elegante' => 'Elegante',
            'amable' => 'Amable',
            'sistema' => 'Ligera',
            'clasica' => 'Clásica',
            'fuerte' => 'Fuerte',
            'geometrica' => 'Geométrica',
        ],
        'esquinas' => [
            'plantilla' => 'Según la plantilla',
            'rectas' => 'Rectas',
            'suaves' => 'Suaves',
            'redondeadas' => 'Redondeadas',
        ],
        'fondo' => [
            'marfil' => 'Marfil',
            'blanco' => 'Blanco',
            'piedra' => 'Gris cálido',
            'tenue' => 'Tinte de su color',
        ],
        'portada_estilo' => [
            'suave' => 'Suave',
            'intensa' => 'Intensa',
        ],
        'foto_producto' => [
            'plantilla' => 'Según la plantilla',
            'cuadrada' => 'Cuadrada',
            'vertical' => 'Vertical',
            'horizontal' => 'Horizontal',
        ],
        'columnas' => [
            '4' => 'Cuatro',
            '3' => 'Tres',
        ],
        'pie' => [
            'claro' => 'Claro',
            'tenue' => 'Tinte de su color',
            'oscuro' => 'Oscuro',
        ],
        // Mediano es el tamaño que el logo tuvo siempre: ninguna tienda cambia sola.
        'logo_tamano' => [
            'mediano' => 'Mediano',
            'chico' => 'Chico',
            'grande' => 'Grande',
        ],
        // Presentación del logo (03/12/2026). Las primeras opciones dejan el logo como siempre.
        'logo_forma' => [
            'original' => 'Tal como es',
            'redondeada' => 'Redondeada',
            'circulo' => 'Círculo',
        ],
        'logo_marco' => [
            'ninguno' => 'Sin placa',
            'blanco' => 'Blanca',
            'color' => 'De su color',
            'oscuro' => 'Oscura',
        ],
        'logo_contorno' => [
            'ninguno' => 'Sin contorno',
            'fino' => 'Fino',
            'grueso' => 'Grueso',
        ],
        'logo_contorno_color' => [
            'tienda' => 'Principal',
            'secundario' => 'Secundario',
            'blanco' => 'Blanco',
            'oscuro' => 'Oscuro',
        ],
        'anuncio_color' => [
            'tienda' => 'Principal',
            'secundario' => 'Secundario',
            'oscuro' => 'Oscuro',
            'claro' => 'Claro',
        ],
        // Títulos e íconos (03/12/2026). Las primeras opciones son las de siempre.
        'color_titulos' => [
            'oscuro' => 'Oscuros',
            'tienda' => 'De su color',
        ],
        'iconos' => [
            'normal' => 'Normales',
            'fino' => 'Finos',
            'grueso' => 'Gruesos',
        ],
        'iconos_fondo' => [
            'suave' => 'Fondo suave',
            'circulo' => 'Círculo',
            'relleno' => 'De su color',
            'sin' => 'Sin fondo',
        ],
        // Encabezado (03/12/2026): cualquiera de los tres, con cualquier plantilla.
        'encabezado' => [
            'plantilla' => 'Según la plantilla',
            'clasico' => 'Claro, con buscador',
            'color' => 'De su color',
            'centrado' => 'Logo al centro',
        ],
        'encabezado_al_bajar' => [
            'plantilla' => 'Según la plantilla',
            'fijo' => 'Se queda arriba',
            'normal' => 'Se va con la página',
        ],
        // Encabezado sobre la portada (04/12/2026). Solo cambia el inicio con una portada de foto de borde a borde.
        'encabezado_portada' => [
            'normal' => 'Con su fondo',
            'transparente' => 'Transparente sobre la foto de la portada',
        ],
        // Botones y tarjetas (03/12/2026). Las primeras opciones son las de siempre.
        'botones' => [
            'relleno' => 'Relleno',
            'contorno' => 'Solo contorno',
            'pildora' => 'Píldora',
            'mayusculas' => 'Mayúsculas',
        ],
        'tarjeta' => [
            'plantilla' => 'Según la plantilla',
            'borde' => 'Con borde',
            'sombra' => 'Con sombra',
            'plana' => 'Sin marco',
        ],
        'etiqueta_oferta' => [
            'secundario' => 'Secundario',
            'tienda' => 'Principal',
            'rojo' => 'Rojo',
            'oscuro' => 'Oscuro',
        ],
    ];

    /** Casillas (sí o no) y su valor por defecto. */
    public const BANDERAS = [
        'mostrar_descripcion' => true,
        'whatsapp_flotante' => false,
        // Activa por defecto: la página solo existe si la tienda tiene alguna ubicación.
        'mostrar_ubicaciones' => true,
        'nombre_con_logo' => false,
        'redes_flotantes' => false,
        // Ficha de producto (04/12/2026): pestañas apagadas y relacionados a la vista, como siempre.
        'ficha_pestanas' => false,
        'ficha_relacionados' => true,
    ];

    /**
     * Clases de cada opción de presentación del logo. Salen de aquí, nunca de
     * la base, y el panel las usa para pintar sus muestras igual que la vitrina.
     */
    public const CLASES_LOGO = [
        'logo_forma' => [
            'original' => 'object-contain',
            'redondeada' => 'rounded-xl object-contain',
            'circulo' => 'aspect-square rounded-full object-cover',
        ],
        'logo_marco' => [
            'ninguno' => '',
            'blanco' => 'bg-white p-1',
            'color' => 'bg-tienda p-1',
            'oscuro' => 'bg-stone-900 p-1',
        ],
        'logo_contorno' => [
            'ninguno' => '',
            'fino' => 'ring-2',
            'grueso' => 'ring-4',
        ],
        'logo_contorno_color' => [
            'tienda' => 'ring-tienda',
            'secundario' => 'ring-tienda-secundario',
            'blanco' => 'ring-white',
            'oscuro' => 'ring-stone-900',
        ],
    ];

    /** Descripción breve de cada tipografía para el panel. */
    public const DESCRIPCION_TIPOGRAFIA = [
        'plantilla' => 'La que trae la plantilla elegida.',
        'moderna' => 'Instrument Sans: clara y actual.',
        'elegante' => 'Títulos con serifa (Lora), texto limpio.',
        'amable' => 'Nunito: redondeada y cercana.',
        'sistema' => 'La del teléfono del comprador: la más rápida.',
        'clasica' => 'Títulos de revista (Playfair Display), texto limpio.',
        'fuerte' => 'Títulos altos y firmes (Oswald), texto limpio.',
        'geometrica' => 'Montserrat: redonda y moderna.',
    ];

    /** Secciones de la portada, en su orden por defecto. */
    public const SECCIONES = [
        'ventajas' => 'Ventajas de comprar aquí',
        'categorias' => 'Comprar por categoría',
        'destacados' => 'Productos destacados',
        'novedades' => 'Lo más nuevo',
        'nosotros' => 'Sobre nosotros',
    ];

    /** Visibles por defecto: «Sobre nosotros» se activa cuando el comercio la escribe. */
    private const SECCIONES_POR_DEFECTO = ['ventajas', 'categorias', 'destacados', 'novedades'];

    /** Iconos permitidos en las ventajas (todos existen en <x-icono>). */
    public const ICONOS_VENTAJA = [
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
    ];

    public const MAXIMO_VENTAJAS = 4;

    /** Garantías propias bajo el botón de compra; sin ninguna, la ficha muestra las de siempre. */
    public const MAXIMO_INSIGNIAS = 3;

    /** Redes admitidas y los únicos sitios a los que puede apuntar cada una. */
    public const REDES = [
        'facebook' => ['Facebook', ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'fb.com']],
        'instagram' => ['Instagram', ['instagram.com', 'www.instagram.com']],
        'tiktok' => ['TikTok', ['tiktok.com', 'www.tiktok.com']],
        'youtube' => ['YouTube', ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be']],
    ];

    /** Largo máximo de cada texto libre (caracteres). */
    public const LARGOS = [
        'anuncio' => 120,
        'anuncio_2' => 120,
        'anuncio_3' => 120,
        'portada_antetitulo' => 40,
        'portada_titulo' => 80,
        'portada_subtitulo' => 200,
        'portada_boton' => 30,
        'nosotros_titulo' => 80,
        'nosotros_texto' => 800,
        'ventaja' => 50,
        'insignia' => 60,
        'ficha_envios' => 800,
        'relacionados_titulo' => 60,
        'red' => 255,
    ];

    /** Fuentes que se cargan para cada tipografía (alias de las familias de vite.config.js). */
    private const FUENTES = [
        'moderna' => ['instrument-sans'],
        'elegante' => ['instrument-sans', 'lora'],
        'amable' => ['nunito'],
        'sistema' => [],
        'clasica' => ['instrument-sans', 'playfair-display'],
        'fuerte' => ['instrument-sans', 'oswald'],
        'geometrica' => ['montserrat'],
    ];

    private const VENTAJAS_POR_DEFECTO = [
        ['icono' => 'camion', 'texto' => 'Envíos a todo el país'],
        ['icono' => 'escudo', 'texto' => 'Compra segura'],
        ['icono' => 'check-circulo', 'texto' => 'Precios con IVA incluido'],
    ];

    /**
     * @param  list<string>  $secciones  visibles, en orden
     * @param  list<array{icono: string, texto: string}>  $ventajas
     * @param  array<string, string>  $redes
     */
    private function __construct(
        public readonly string $tipografia,
        public readonly string $esquinas,
        public readonly string $fondo,
        public readonly string $portadaEstilo,
        public readonly string $fotoProducto,
        public readonly int $columnas,
        public readonly string $pie,
        public readonly string $logoTamano,
        public readonly string $logoForma,
        public readonly string $logoMarco,
        public readonly string $logoContorno,
        public readonly string $logoContornoColor,
        public readonly bool $mostrarDescripcion,
        public readonly bool $whatsappFlotante,
        public readonly bool $mostrarUbicaciones,
        public readonly string $encabezado,
        public readonly string $encabezadoAlBajar,
        public readonly string $encabezadoPortada,
        public readonly bool $nombreConLogo,
        public readonly string $botones,
        public readonly string $tarjeta,
        public readonly string $etiquetaOferta,
        public readonly string $colorTitulos,
        public readonly string $iconos,
        public readonly string $iconosFondo,
        public readonly ?string $anuncio,
        public readonly ?string $anuncio2,
        public readonly ?string $anuncio3,
        public readonly string $anuncioColor,
        public readonly ?string $portadaAntetitulo,
        public readonly ?string $portadaTitulo,
        public readonly ?string $portadaSubtitulo,
        public readonly ?string $portadaBoton,
        public readonly ?string $nosotrosTitulo,
        public readonly ?string $nosotrosTexto,
        public readonly array $secciones,
        public readonly array $ventajas,
        public readonly array $redes,
        public readonly bool $redesFlotantes,
        public readonly bool $fichaPestanas,
        public readonly bool $fichaRelacionados,
        public readonly ?string $fichaEnvios,
        public readonly ?string $relacionadosTitulo,
        public readonly array $insignias,
    ) {}

    public static function porDefecto(): self
    {
        return self::desdeArreglo([]);
    }

    public static function desdeJson(?string $json): self
    {
        $datos = is_string($json) && $json !== '' ? json_decode($json, true) : null;

        return self::desdeArreglo(is_array($datos) ? $datos : []);
    }

    /** Normaliza cualquier arreglo: lo que no esté en la lista blanca cae al valor por defecto. */
    public static function desdeArreglo(array $datos): self
    {
        return new self(
            self::opcion($datos, 'tipografia'),
            self::opcion($datos, 'esquinas'),
            self::opcion($datos, 'fondo'),
            self::opcion($datos, 'portada_estilo'),
            self::opcion($datos, 'foto_producto'),
            (int) self::opcion($datos, 'columnas'),
            self::opcion($datos, 'pie'),
            self::opcion($datos, 'logo_tamano'),
            self::opcion($datos, 'logo_forma'),
            self::opcion($datos, 'logo_marco'),
            self::opcion($datos, 'logo_contorno'),
            self::opcion($datos, 'logo_contorno_color'),
            self::bandera($datos, 'mostrar_descripcion'),
            self::bandera($datos, 'whatsapp_flotante'),
            self::bandera($datos, 'mostrar_ubicaciones'),
            self::opcion($datos, 'encabezado'),
            self::opcion($datos, 'encabezado_al_bajar'),
            self::opcion($datos, 'encabezado_portada'),
            self::bandera($datos, 'nombre_con_logo'),
            self::opcion($datos, 'botones'),
            self::opcion($datos, 'tarjeta'),
            self::opcion($datos, 'etiqueta_oferta'),
            self::opcion($datos, 'color_titulos'),
            self::opcion($datos, 'iconos'),
            self::opcion($datos, 'iconos_fondo'),
            self::texto($datos, 'anuncio'),
            self::texto($datos, 'anuncio_2'),
            self::texto($datos, 'anuncio_3'),
            self::opcion($datos, 'anuncio_color'),
            self::texto($datos, 'portada_antetitulo'),
            self::texto($datos, 'portada_titulo'),
            self::texto($datos, 'portada_subtitulo'),
            self::texto($datos, 'portada_boton'),
            self::texto($datos, 'nosotros_titulo'),
            self::texto($datos, 'nosotros_texto'),
            self::secciones($datos['secciones'] ?? null),
            self::ventajas($datos['ventajas'] ?? null),
            self::redes($datos['redes'] ?? null),
            self::bandera($datos, 'redes_flotantes'),
            self::bandera($datos, 'ficha_pestanas'),
            self::bandera($datos, 'ficha_relacionados'),
            self::texto($datos, 'ficha_envios'),
            self::texto($datos, 'relacionados_titulo'),
            self::insignias($datos['insignias'] ?? null),
        );
    }

    /** @return array<string, mixed> */
    public function aArreglo(): array
    {
        return [
            'tipografia' => $this->tipografia,
            'esquinas' => $this->esquinas,
            'fondo' => $this->fondo,
            'portada_estilo' => $this->portadaEstilo,
            'foto_producto' => $this->fotoProducto,
            'columnas' => $this->columnas,
            'pie' => $this->pie,
            'logo_tamano' => $this->logoTamano,
            'logo_forma' => $this->logoForma,
            'logo_marco' => $this->logoMarco,
            'logo_contorno' => $this->logoContorno,
            'logo_contorno_color' => $this->logoContornoColor,
            'mostrar_descripcion' => $this->mostrarDescripcion,
            'whatsapp_flotante' => $this->whatsappFlotante,
            'mostrar_ubicaciones' => $this->mostrarUbicaciones,
            'encabezado' => $this->encabezado,
            'encabezado_al_bajar' => $this->encabezadoAlBajar,
            'encabezado_portada' => $this->encabezadoPortada,
            'nombre_con_logo' => $this->nombreConLogo,
            'botones' => $this->botones,
            'tarjeta' => $this->tarjeta,
            'etiqueta_oferta' => $this->etiquetaOferta,
            'color_titulos' => $this->colorTitulos,
            'iconos' => $this->iconos,
            'iconos_fondo' => $this->iconosFondo,
            'anuncio' => $this->anuncio,
            'anuncio_2' => $this->anuncio2,
            'anuncio_3' => $this->anuncio3,
            'anuncio_color' => $this->anuncioColor,
            'portada_antetitulo' => $this->portadaAntetitulo,
            'portada_titulo' => $this->portadaTitulo,
            'portada_subtitulo' => $this->portadaSubtitulo,
            'portada_boton' => $this->portadaBoton,
            'nosotros_titulo' => $this->nosotrosTitulo,
            'nosotros_texto' => $this->nosotrosTexto,
            'secciones' => $this->secciones,
            'ventajas' => $this->ventajas,
            'redes' => $this->redes,
            'redes_flotantes' => $this->redesFlotantes,
            'ficha_pestanas' => $this->fichaPestanas,
            'ficha_relacionados' => $this->fichaRelacionados,
            'ficha_envios' => $this->fichaEnvios,
            'relacionados_titulo' => $this->relacionadosTitulo,
            'insignias' => $this->insignias,
        ];
    }

    /**
     * Lo que se muestra con el plan vigente: lo que el plan no incluye vuelve al
     * valor por defecto. Lo guardado no se toca, así que al subir de plan
     * reaparece tal como el comercio lo dejó.
     *
     * @param  list<FuncionPlan>  $funciones
     */
    public function limitadaA(array $funciones): self
    {
        $datos = $this->aArreglo();
        $defecto = self::porDefecto()->aArreglo();

        if (! in_array(FuncionPlan::TipografiasExtra, $funciones, true)) {
            $datos['tipografia'] = $defecto['tipografia'];
        }
        if (! in_array(FuncionPlan::SeccionesPortada, $funciones, true)) {
            foreach (['secciones', 'ventajas', 'nosotros_titulo', 'nosotros_texto'] as $campo) {
                $datos[$campo] = $defecto[$campo];
            }
        }
        if (! in_array(FuncionPlan::RedesYWhatsApp, $funciones, true)) {
            $datos['redes'] = [];
            $datos['whatsapp_flotante'] = false;
            $datos['redes_flotantes'] = false;
        }

        return self::desdeArreglo($datos);
    }

    /** Tipografía real: «según la plantilla» se resuelve aquí. */
    public function tipografiaEfectiva(PlantillaVitrina $plantilla): string
    {
        if ($this->tipografia !== 'plantilla') {
            return $this->tipografia;
        }

        return $plantilla === PlantillaVitrina::Minimalista ? 'elegante' : 'moderna';
    }

    /** @return list<string> familias que la página debe cargar */
    public function fuentes(PlantillaVitrina $plantilla): array
    {
        return self::FUENTES[$this->tipografiaEfectiva($plantilla)];
    }

    public function fotoEfectiva(PlantillaVitrina $plantilla): string
    {
        if ($this->fotoProducto !== 'plantilla') {
            return $this->fotoProducto;
        }

        return match ($plantilla) {
            PlantillaVitrina::Clasica => 'cuadrada',
            default => 'vertical',
        };
    }

    /** Clase de proporción de la foto de la tarjeta. Sale de un match, no de la base. */
    public function claseFoto(PlantillaVitrina $plantilla): string
    {
        return match ($this->fotoEfectiva($plantilla)) {
            'vertical' => 'aspect-4/5',
            'horizontal' => 'aspect-4/3',
            default => 'aspect-square',
        };
    }

    /**
     * Clases del logo en el encabezado. Salen de un match, no de la base. La
     * plantilla minimalista lo pone al centro y más grande ($grande).
     */
    public function claseLogo(bool $grande = false): string
    {
        return $this->claseTamanoLogo($grande).' w-auto '.$this->clasePresentacionLogo();
    }

    /** Forma, placa y contorno elegidos, sin el tamaño (la portada usa el suyo). */
    public function clasePresentacionLogo(): string
    {
        $clases = [
            self::CLASES_LOGO['logo_forma'][$this->logoForma],
            self::CLASES_LOGO['logo_marco'][$this->logoMarco],
        ];
        if ($this->logoContorno !== 'ninguno') {
            $clases[] = self::CLASES_LOGO['logo_contorno'][$this->logoContorno];
            $clases[] = self::CLASES_LOGO['logo_contorno_color'][$this->logoContornoColor];
        }

        return implode(' ', array_filter($clases));
    }

    private function claseTamanoLogo(bool $grande): string
    {
        // Más grandes desde el 03/12/2026: el logo es lo que le da el toque a la tienda.
        return match ([$this->logoTamano, $grande]) {
            ['chico', false] => 'h-10 max-w-48',
            ['grande', false] => 'h-16 max-w-64 sm:h-20 sm:max-w-80',
            ['chico', true] => 'h-12 max-w-56',
            ['grande', true] => 'h-20 max-w-72 sm:h-28 sm:max-w-96',
            [$this->logoTamano, true] => 'h-16 max-w-64 sm:h-20 sm:max-w-80',
            default => 'h-12 max-w-56 sm:h-14 sm:max-w-64',
        };
    }

    /** Ancho de la imagen que se pide al almacén: el doble del que se ve, para pantallas densas. */
    public function anchoLogo(): int
    {
        return $this->logoTamano === 'chico' ? 400 : 800;
    }

    /** Encabezado real: «según la plantilla» se resuelve aquí. */
    public function encabezadoEfectivo(PlantillaVitrina $plantilla): string
    {
        if ($this->encabezado !== 'plantilla') {
            return $this->encabezado;
        }

        return match ($plantilla) {
            PlantillaVitrina::Moderna => 'color',
            PlantillaVitrina::Minimalista => 'centrado',
            default => 'clasico',
        };
    }

    /**
     * El encabezado va transparente sobre esta sección: la opción está
     * encendida y la sección es una portada con la foto detrás del texto, de
     * borde a borde («Imagen de fondo» o «Tarjeta»; la enmarcada no, su marco
     * chocaría con el encabezado). Quien la llama decide que sea la primera.
     */
    public function encabezadoSobre(Bloque $bloque): bool
    {
        return $this->encabezadoPortada === 'transparente'
            && $bloque->tipo === 'portada'
            && $bloque->a('imagen') !== null
            && in_array($bloque->a('estilo') ?? 'fondo', ['fondo', 'tarjeta'], true)
            && $bloque->a('ancho') !== 'caja';
    }

    /** La minimalista siempre se desplazó con la página; las otras se quedan arriba. */
    public function encabezadoFijo(PlantillaVitrina $plantilla): bool
    {
        return match ($this->encabezadoAlBajar) {
            'fijo' => true,
            'normal' => false,
            default => $plantilla !== PlantillaVitrina::Minimalista,
        };
    }

    /** Marco real de la tarjeta de producto según el estilo de la rejilla. */
    public function tarjetaEfectiva(string $estilo): string
    {
        if ($this->tarjeta !== 'plantilla') {
            return $this->tarjeta;
        }

        return match ($estilo) {
            'moderna' => 'sombra',
            'minimalista' => 'plana',
            default => 'borde',
        };
    }

    /** Clases de la etiqueta de oferta. Salen de un match, no de la base. */
    public function claseEtiquetaOferta(): string
    {
        return match ($this->etiquetaOferta) {
            'tienda' => 'bg-tienda text-tienda-texto',
            'rojo' => 'bg-red-600 text-white',
            'oscuro' => 'bg-stone-900 text-white',
            default => 'bg-tienda-secundario text-tienda-secundario-texto',
        };
    }

    /** @return list<string> los mensajes del anuncio que tienen texto, en orden */
    public function anuncios(): array
    {
        return array_values(array_filter([$this->anuncio, $this->anuncio2, $this->anuncio3], fn (?string $texto) => $texto !== null));
    }

    /** Clases de la franja del anuncio. Salen de un match, no de la base. */
    public function claseAnuncio(): string
    {
        return match ($this->anuncioColor) {
            'secundario' => 'bg-tienda-secundario text-tienda-secundario-texto',
            'oscuro' => 'bg-stone-900 text-white',
            'claro' => 'bg-white text-stone-800 border-b border-stone-200',
            default => 'bg-tienda text-tienda-texto',
        };
    }

    public function muestra(string $seccion): bool
    {
        return in_array($seccion, $this->secciones, true);
    }

    /** @return list<string> todas las secciones: primero las visibles en su orden, luego las ocultas */
    public function seccionesParaEditar(): array
    {
        return array_values(array_unique([...$this->secciones, ...array_keys(self::SECCIONES)]));
    }

    private static function opcion(array $datos, string $campo): string
    {
        $permitidas = array_map('strval', array_keys(self::OPCIONES[$campo]));
        $valor = $datos[$campo] ?? null;
        $valor = is_int($valor) ? (string) $valor : $valor;

        return is_string($valor) && in_array($valor, $permitidas, true) ? $valor : $permitidas[0];
    }

    private static function bandera(array $datos, string $campo): bool
    {
        $valor = $datos[$campo] ?? null;

        return is_bool($valor) ? $valor : self::BANDERAS[$campo];
    }

    private static function texto(array $datos, string $campo): ?string
    {
        $valor = $datos[$campo] ?? null;

        if (! is_string($valor)) {
            return null;
        }

        $valor = trim($valor);

        return $valor === '' || mb_strlen($valor) > self::LARGOS[$campo] ? null : $valor;
    }

    /** @return list<string> */
    private static function secciones(mixed $valor): array
    {
        if (! is_array($valor)) {
            return self::SECCIONES_POR_DEFECTO;
        }

        return array_values(array_unique(array_filter(
            $valor,
            fn ($seccion) => is_string($seccion) && array_key_exists($seccion, self::SECCIONES),
        )));
    }

    /** @return list<array{icono: string, texto: string}> */
    private static function ventajas(mixed $valor): array
    {
        if (! is_array($valor)) {
            return self::VENTAJAS_POR_DEFECTO;
        }

        $ventajas = [];
        foreach ($valor as $ventaja) {
            $icono = is_array($ventaja) ? ($ventaja['icono'] ?? null) : null;
            $texto = is_array($ventaja) && is_string($ventaja['texto'] ?? null) ? trim($ventaja['texto']) : '';

            if (is_string($icono) && array_key_exists($icono, self::ICONOS_VENTAJA) && $texto !== '' && mb_strlen($texto) <= self::LARGOS['ventaja']) {
                $ventajas[] = ['icono' => $icono, 'texto' => $texto];
            }
        }

        return array_slice($ventajas, 0, self::MAXIMO_VENTAJAS);
    }

    /** @return list<array{icono: string, texto: string}> las que tienen ícono válido y texto, hasta tres */
    private static function insignias(mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $insignias = [];
        foreach ($valor as $insignia) {
            $icono = is_array($insignia) ? ($insignia['icono'] ?? null) : null;
            $texto = is_array($insignia) && is_string($insignia['texto'] ?? null) ? trim($insignia['texto']) : '';

            if (is_string($icono) && array_key_exists($icono, self::ICONOS_VENTAJA) && $texto !== '' && mb_strlen($texto) <= self::LARGOS['insignia']) {
                $insignias[] = ['icono' => $icono, 'texto' => $texto];
            }
        }

        return array_slice($insignias, 0, self::MAXIMO_INSIGNIAS);
    }

    /** @return array<string, string> */
    private static function redes(mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $redes = [];
        foreach (array_keys(self::REDES) as $red) {
            if (is_string($valor[$red] ?? null) && self::enlaceDeRedValido($red, $valor[$red])) {
                $redes[$red] = $valor[$red];
            }
        }

        return $redes;
    }

    /**
     * https, sin usuario ni contraseña, y el host exacto de la red: ni
     * subdominios ajenos (facebook.com.evil.test) ni la red en la consulta.
     */
    public static function enlaceDeRedValido(string $red, string $url): bool
    {
        if (! array_key_exists($red, self::REDES) || mb_strlen($url) > self::LARGOS['red'] || preg_match('/[\s"\'<>\\\\]/', $url) === 1) {
            return false;
        }

        $partes = parse_url($url);

        return is_array($partes)
            && strtolower($partes['scheme'] ?? '') === 'https'
            && ! isset($partes['user'])
            && ! isset($partes['pass'])
            && ! isset($partes['port'])
            && in_array(strtolower($partes['host'] ?? ''), self::REDES[$red][1], true);
    }
}
