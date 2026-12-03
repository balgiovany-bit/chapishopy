<?php

namespace App\Servicios\Plataforma\Demostracion;

use App\Enums\PlantillaVitrina;
use App\Enums\RegimenFiscal;
use App\Enums\RubroTienda;

/**
 * Datos fijos de las tres tiendas de demostración (decisión del usuario,
 * 02/12/2026: sin Faker, para poder cargarlas en el servidor de producción y
 * que salgan idénticas cada vez). Los usa el cargador de la demostración y,
 * en desarrollo, los seeders. Todo correo termina en .test: nunca llega a nadie.
 */
final class DatosDemostracion
{
    /**
     * slug => [nombre, municipio, tipo de tienda, latitud, longitud, régimen,
     * [color primario, secundario], plantilla, orden del plan]. Una por plan:
     * Gratis, Emprendedor y Comercio; dos en régimen general y una pequeño
     * contribuyente, para mostrar los dos tipos de factura.
     */
    public const TIENDAS = [
        'armeria-el-quetzal' => ['Armería El Quetzal', 'Guatemala', RubroTienda::Armeria, '14.634915', '-90.506882', RegimenFiscal::General, ['#3F4A2B', '#C9A227'], PlantillaVitrina::Clasica, 0, '1000000'],
        'moda-la-ceiba' => ['Moda La Ceiba', 'Quetzaltenango', RubroTienda::Ropa, '14.834722', '-91.518056', RegimenFiscal::PequenoContribuyente, ['#9F1239', '#F59E0B'], PlantillaVitrina::Moderna, 1, '1007919'],
        'tecno-kukulcan' => ['Tecno Kukulcán', 'Mixco', RubroTienda::Tecnologia, '14.630600', '-90.606400', RegimenFiscal::General, ['#1D4ED8', '#06B6D4'], PlantillaVitrina::Minimalista, 2, '1015838'],
    ];

    public const CATALOGOS = [
        // Plan Gratis: hasta 20 productos y 3 variantes por producto. Los
        // accesorios se compran en línea; armas y municiones solo están en vitrina
        // (octavo dato en true): se muestran con su precio y dónde conseguirlas, y
        // se compran en la tienda con la licencia de la DIGECAM (decisión del usuario).
        'armeria-el-quetzal' => [
            'categorias' => [
                'Fundas y portación' => ['Fundas', 'Cinturones y portacargadores'],
                'Ópticas y miras' => ['Miras réflex', 'Linternas tácticas'],
                'Limpieza y mantenimiento' => ['Kits de limpieza', 'Lubricantes'],
                'Protección' => ['Protección auditiva', 'Lentes de tiro'],
                'Armas' => ['Pistolas', 'Revólveres', 'Escopetas'],
                'Municiones' => ['Calibre 9 mm', 'Calibre .38', 'Calibre 12'],
            ],
            // Categorías «solo vitrina»: lo que tienen nunca se vende en línea (decisión del usuario, 03/12).
            'solo_vitrina' => ['Armas', 'Municiones'],
            'productos' => [
                ['Funda de polímero para Glock 17/19', 'Fundas', '350.00', 20, 'Retención por clic, para llevar a la cintura.', null, true],
                ['Funda de cuero para llevar por dentro', 'Fundas', '275.00', 15, 'Cuero curtido con clip de acero.', '320.00', false],
                ['Portacargador doble', 'Cinturones y portacargadores', '180.00', 25, 'Para cargadores de 9 mm y .40.', null, false],
                ['Mira réflex de punto rojo', 'Miras réflex', '1450.00', 8, 'Punto de 2 MOA con diez niveles de brillo.', '1650.00', false],
                ['Linterna táctica de 1000 lúmenes', 'Linternas tácticas', '620.00', 14, 'Recargable por USB-C, resistente al agua.', null, false],
                ['Kit de limpieza universal', 'Kits de limpieza', '295.00', 30, 'Cepillos, baquetas y paños para varios calibres.', null, true],
                ['Baqueta de limpieza 9 mm', 'Kits de limpieza', '85.00', 40, 'Aluminio, con punta de bronce.', null, false],
                ['Aceite lubricante 120 ml', 'Lubricantes', '95.00', 50, 'Limpia, lubrica y protege contra la corrosión.', null, false],
                ['Orejeras electrónicas de tiro', 'Protección auditiva', '780.00', 10, 'Bloquean el disparo y dejan oír la voz.', null, false],
                ['Tapones auditivos (5 pares)', 'Protección auditiva', '45.00', 80, 'Espuma suave, reducción de 32 dB.', null, false],
                ['Lentes de tiro con tres micas', 'Lentes de tiro', '240.00', 22, 'Micas transparente, amarilla y oscura.', '280.00', false],
                ['Pistola 9 mm compacta', 'Pistolas', '6850.00', 5, 'Cargador de 15 tiros y armazón de polímero.', null, false, true],
                ['Pistola 9 mm de servicio', 'Pistolas', '7900.00', 4, 'Cañón de 4.5 pulgadas y miras de tres puntos.', null, false, true],
                ['Revólver .38 Special', 'Revólveres', '5200.00', 3, 'Seis tiros, cañón de 4 pulgadas.', null, false, true],
                ['Escopeta calibre 12 de bomba', 'Escopetas', '4600.00', 3, 'Cañón de 18.5 pulgadas, para cinco cartuchos.', null, false, true],
                ['Munición 9 mm (caja de 50)', 'Calibre 9 mm', '275.00', 40, 'Punta redonda encamisada, 115 grains.', null, false, true],
                ['Munición .38 Special (caja de 50)', 'Calibre .38', '310.00', 30, 'Punta de plomo, 158 grains.', null, false, true],
                ['Cartuchos calibre 12 (caja de 25)', 'Calibre 12', '225.00', 25, 'Perdigón número 8, para tiro deportivo.', null, false, true],
            ],
            'combinados' => [
                ['Cinturón táctico reforzado', 'Cinturones y portacargadores', [['Talla', 'S, M, G']], '225.00', 10, 'Doble capa de nailon con hebilla de acero.'],
            ],
        ],
        // Plan Emprendedor: hasta 300 productos y 20 variantes por producto.
        'moda-la-ceiba' => [
            'categorias' => [
                'Mujer' => ['Blusas', 'Vestidos'],
                'Hombre' => ['Camisas', 'Playeras'],
                'Calzado' => ['Tenis', 'Sandalias'],
                'Accesorios' => ['Gorras', 'Mochilas'],
            ],
            'productos' => [
                ['Vestido floral midi', 'Vestidos', '345.00', 12, 'Tela fresca de viscosa, con cinturón.', '395.00', true],
                ['Vestido de mezclilla', 'Vestidos', '295.00', 10, 'Mezclilla ligera con botones al frente.', null, false],
                ['Camisa guayabera', 'Camisas', '275.00', 15, 'Lino y algodón, con bordado en el pecho.', null, false],
                ['Playera básica de algodón', 'Playeras', '75.00', 60, 'Algodón peinado, no se encoge.', '90.00', false],
                ['Playera polo', 'Playeras', '145.00', 30, 'Piqué de algodón con cuello tejido.', null, false],
                ['Sandalias de cuero', 'Sandalias', '210.00', 18, 'Suela antideslizante, hechas en Pastores.', null, false],
                ['Gorra bordada', 'Gorras', '95.00', 35, 'Ajustable, bordado de la ceiba.', null, false],
                ['Mochila de lona', 'Mochilas', '260.00', 12, 'Bolsillo acolchado para computadora.', null, false],
                ['Cinturón de cuero', 'Accesorios', '125.00', 25, 'Cuero legítimo con hebilla de metal.', null, false],
            ],
            'combinados' => [
                ['Blusa de lino manga corta', 'Blusas', [['Talla', 'S, M, G'], ['Color', 'Blanco, Rosa']], '165.00', 8, 'Lino lavado, corte holgado.'],
                ['Camisa Oxford manga larga', 'Camisas', [['Talla', 'S, M, G, XG']], '245.00', 10, 'Algodón Oxford, para oficina o fin de semana.'],
                ['Tenis urbanos blancos', 'Tenis', [['Talla', '38, 39, 40, 41, 42']], '425.00', 6, 'Piel sintética y suela de goma.'],
            ],
        ],
        // Plan Comercio: sin límites.
        'tecno-kukulcan' => [
            'categorias' => [
                'Celulares' => ['Teléfonos', 'Fundas y protectores'],
                'Computación' => ['Laptops', 'Periféricos'],
                'Audio' => ['Audífonos', 'Bocinas'],
                'Energía' => ['Cargadores', 'Baterías portátiles'],
            ],
            'productos' => [
                ['Teléfono Android 64 GB', 'Teléfonos', '1399.00', 15, 'Pantalla de 6.5 pulgadas y batería de 5000 mAh.', '1599.00', false],
                ['Funda antigolpes transparente', 'Fundas y protectores', '65.00', 80, 'Esquinas reforzadas, no se pone amarilla.', null, false],
                ['Protector de pantalla de vidrio', 'Fundas y protectores', '45.00', 120, 'Vidrio templado 9H, fácil de colocar.', null, false],
                ['Laptop 15.6" con 16 GB y 512 GB', 'Laptops', '6499.00', 6, 'Procesador de ocho núcleos, ideal para trabajo y estudio.', '6999.00', true],
                ['Mouse inalámbrico', 'Periféricos', '125.00', 45, 'Silencioso, con receptor USB.', null, false],
                ['Teclado mecánico', 'Periféricos', '495.00', 20, 'Distribución en español, luz blanca.', null, false],
                ['Audífonos con cancelación de ruido', 'Audífonos', '895.00', 18, 'Bluetooth, 30 horas de batería.', null, true],
                ['Audífonos de cable', 'Audífonos', '85.00', 60, 'Conector de 3.5 mm con micrófono.', null, false],
                ['Bocina Bluetooth resistente al agua', 'Bocinas', '450.00', 25, 'Doce horas de música, para la playa o el río.', '520.00', false],
                ['Cargador rápido USB-C 30 W', 'Cargadores', '165.00', 50, 'Carga el teléfono al 50 % en media hora.', null, false],
                ['Batería portátil 20,000 mAh', 'Baterías portátiles', '295.00', 35, 'Dos salidas, carga dos teléfonos a la vez.', null, false],
            ],
            'combinados' => [
                ['Teléfono Android 128 GB', 'Teléfonos', [['Color', 'Negro, Azul']], '2199.00', 10, 'Cámara de 50 MP y carga rápida.'],
            ],
        ],
    ];

    /**
     * Búsqueda en el banco de fotos (en inglés, que es como mejor responde) para la foto
     * de cada producto. La usa solo demo:fotos, una vez, en desarrollo.
     */
    public const FOTOS = [
        'Funda de polímero para Glock 17/19' => 'pistol holster',
        'Funda de cuero para llevar por dentro' => 'leather gun holster',
        'Portacargador doble' => 'tactical belt magazine pouch',
        'Mira réflex de punto rojo' => 'rifle scope',
        'Linterna táctica de 1000 lúmenes' => 'tactical flashlight',
        'Kit de limpieza universal' => 'pistol disassembled',
        'Baqueta de limpieza 9 mm' => 'cleaning brushes',
        'Aceite lubricante 120 ml' => 'oil bottle lubricant',
        'Orejeras electrónicas de tiro' => 'hearing protection earmuffs',
        'Tapones auditivos (5 pares)' => 'earplugs',
        'Lentes de tiro con tres micas' => 'safety glasses',
        'Pistola 9 mm compacta' => 'handgun pistol',
        'Pistola 9 mm de servicio' => 'semi automatic pistol',
        'Revólver .38 Special' => 'revolver',
        'Escopeta calibre 12 de bomba' => 'shotgun',
        'Munición 9 mm (caja de 50)' => 'pistol ammunition bullets',
        'Munición .38 Special (caja de 50)' => 'revolver bullets',
        'Cartuchos calibre 12 (caja de 25)' => 'shotgun shells',
        'Cinturón táctico reforzado' => 'tactical belt buckle',
        'Vestido floral midi' => 'floral midi dress',
        'Vestido de mezclilla' => 'denim dress',
        'Camisa guayabera' => 'white linen shirt',
        'Playera básica de algodón' => 'plain white t-shirt',
        'Playera polo' => 'polo shirt',
        'Sandalias de cuero' => 'leather sandals',
        'Gorra bordada' => 'embroidered cap',
        'Mochila de lona' => 'canvas backpack',
        'Cinturón de cuero' => 'leather belt',
        'Blusa de lino manga corta' => 'linen blouse',
        'Camisa Oxford manga larga' => 'oxford shirt',
        'Tenis urbanos blancos' => 'white sneakers',
        'Teléfono Android 64 GB' => 'android smartphone',
        'Funda antigolpes transparente' => 'clear phone case',
        'Protector de pantalla de vidrio' => 'phone screen protector',
        'Laptop 15.6" con 16 GB y 512 GB' => 'laptop computer',
        'Mouse inalámbrico' => 'computer mouse',
        'Teclado mecánico' => 'computer keyboard',
        'Audífonos con cancelación de ruido' => 'over ear headphones',
        'Audífonos de cable' => 'wired earphones',
        'Bocina Bluetooth resistente al agua' => 'bluetooth speaker',
        'Cargador rápido USB-C 30 W' => 'usb charger cable',
        'Batería portátil 20,000 mAh' => 'power bank charger',
        'Teléfono Android 128 GB' => 'smartphone',
    ];

    /**
     * Lo mismo para la imagen de cada categoría principal (pedido del usuario,
     * 03/12/2026: que se note qué es). Sin foto, la vitrina usa la de su primer producto.
     */
    public const FOTOS_CATEGORIAS = [
        'Fundas y portación' => 'gun holster belt',
        'Ópticas y miras' => 'hunting rifle scope',
        'Limpieza y mantenimiento' => 'gun maintenance',
        'Protección' => 'shooting range',
        'Armas' => 'pistol handgun',
        'Municiones' => 'ammunition bullets',
        'Mujer' => 'woman summer dress',
        'Hombre' => 'man shirt fashion',
        'Calzado' => 'shoes',
        'Accesorios' => 'fashion accessories bag',
        'Celulares' => 'smartphones',
        'Computación' => 'laptop desk',
        'Audio' => 'headphones music',
        'Energía' => 'phone charging',
    ];

    /** [título, contenido en Markdown] */
    public const PAGINAS = [
        ['Envíos y entregas', "Enviamos a los **22 departamentos** de Guatemala.\n\n## Tiempos de entrega\n\n- Ciudad capital: 1 a 2 días hábiles.\n- Interior: 2 a 5 días hábiles.\n\nEl costo del envío se calcula al finalizar la compra según su municipio."],
        ['Cambios y devoluciones', "Si su producto llegó dañado o no es lo que pidió, escríbanos dentro de los **8 días** siguientes a la entrega.\n\n- El producto debe estar sin uso y en su empaque.\n- Le devolvemos el dinero por el mismo medio de pago."],
        ['Quiénes somos', "Somos un comercio guatemalteco que vende en línea con *Chapishopy*.\n\n> Cada pedido sale con su factura electrónica."],
    ];

    /** [departamento, municipio o null, costo, días, envío gratis desde] */
    public const TARIFAS = [
        ['Guatemala', null, '35.00', 2, '400.00'],
        ['Guatemala', 'Guatemala', '25.00', 1, '300.00'],
        ['Sacatepéquez', null, '40.00', 2, null],
        ['Quetzaltenango', null, '50.00', 3, null],
        ['Escuintla', null, '45.00', 3, null],
    ];

    /** Sucursales de más por tienda: [nombre, municipio, dirección, latitud, longitud]. */
    public const SUCURSALES = [
        'armeria-el-quetzal' => [
            ['Sucursal zona 10', 'Guatemala', '12 calle 2-25, zona 10', '14.601100', '-90.510200'],
        ],
    ];

    /** Compradores de la demostración: [nombre, teléfono, acepta promociones]. El correo sale del nombre. */
    public const CLIENTES = [
        ['Ana Lucía Pérez', '55123401', true],
        ['José Manuel Ajú', '55123402', true],
        ['María Fernanda Coyoy', '55123403', false],
        ['Carlos Enrique Tzul', '55123404', true],
        ['Gabriela Morales', '55123405', false],
        ['Luis Fernando Xicay', '55123406', true],
        ['Sofía Alejandra Batz', '55123407', true],
        ['Diego Andrés Cifuentes', '55123408', false],
    ];

    /**
     * El historial de pedidos de cada tienda: [hace cuántos días, comprador
     * (índice de CLIENTES), renglones [[índice de producto, cantidad]], método
     * de pago, estado al que llega]. Los productos son los que se venden en
     * línea, en el orden del catálogo.
     */
    public const PEDIDOS = [
        [58, 0, [[0, 1], [2, 2]], 'contra_entrega', 'ENTREGADO'],
        [52, 1, [[1, 1]], 'transferencia', 'ENTREGADO'],
        [47, 2, [[3, 1]], 'contra_entrega', 'ENTREGADO'],
        [41, 3, [[4, 2], [5, 1]], 'transferencia', 'ENTREGADO'],
        [36, 4, [[6, 3]], 'contra_entrega', 'ENTREGADO'],
        [30, 5, [[0, 1]], 'contra_entrega', 'ENTREGADO'],
        [26, 6, [[7, 1], [2, 1]], 'transferencia', 'ENTREGADO'],
        [21, 0, [[5, 2]], 'contra_entrega', 'ENTREGADO'],
        [17, 7, [[3, 1], [6, 1]], 'contra_entrega', 'CANCELADO'],
        [12, 1, [[8, 1]], 'transferencia', 'ENTREGADO'],
        [8, 3, [[1, 2]], 'contra_entrega', 'EN_RUTA'],
        [5, 2, [[4, 1]], 'transferencia', 'PAGADO'],
        [3, 4, [[0, 1], [7, 1]], 'contra_entrega', 'EN_PREPARACION'],
        [1, 5, [[2, 3]], 'transferencia', 'PENDIENTE'],
        [0, 6, [[6, 1]], 'contra_entrega', 'PENDIENTE'],
    ];

    /** Reseñas de los pedidos entregados, en orden: [estrellas, comentario, respuesta de la tienda o null]. */
    public const RESENAS = [
        [5, 'Llegó al día siguiente y bien empacado. Muy recomendados.', '¡Gracias por su compra! Lo esperamos pronto.'],
        [5, 'Tal como en las fotos. La factura llegó a mi correo.', null],
        [4, 'Buen producto. El envío tardó un día más de lo dicho.', 'Gracias por avisarnos; ya ajustamos los tiempos al interior.'],
        [5, 'Excelente atención por WhatsApp, resolvieron todas mis dudas.', null],
        [4, 'Buena calidad por el precio.', null],
        [5, 'Segunda vez que compro y todo perfecto.', '¡Gracias por la confianza!'],
    ];

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::TIENDAS);
    }

    /** Carpeta del repositorio con las fotos que bajó demo:fotos. */
    public static function carpetaFotos(): string
    {
        return database_path('demo/fotos');
    }
}
