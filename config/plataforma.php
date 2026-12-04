<?php

return [

    /*
    | Lema que acompaña al nombre de la plataforma (APP_NAME) en el logotipo,
    | los pies de página y los correos.
    */
    'lema' => env('PLATAFORMA_LEMA', 'Tu tienda en línea, hecha en Guatemala'),

    /*
    | Plan (por slug) que recibe una tienda que se registra sola desde la
    | página pública.
    */
    'plan_registro' => env('PLATAFORMA_PLAN_REGISTRO', 'gratis'),

    /*
    | Días de prueba al dar de alta una tienda en un plan de paga, y días de
    | gracia después del vencimiento antes de pasar a suspendida.
    */
    /*
    | Contraseña de las cuentas de ejemplo cuando los datos de demostración se
    | siembran fuera de desarrollo (APP_ENV=demo en la VM). La de prueba del
    | repositorio es pública, así que ahí se exige una propia.
    */
    'demo_contrasena' => env('DEMO_CONTRASENA'),

    'dias_prueba' => (int) env('PLATAFORMA_DIAS_PRUEBA', 14),
    'dias_gracia' => (int) env('PLATAFORMA_DIAS_GRACIA', 7),

    /*
    | Cómo identifican la tienda los frentes públicos (vitrina y cuenta del
    | comprador). Cambiar de estrategia es cambiar este valor, no las rutas.
    |
    |   segmento   -> /tienda/{slug}                 (la de ahora)
    |   subdominio -> {slug}.dominio_base            (requiere certificado comodín)
    |   dominio    -> dominio propio mapeado en tabla (trabajo futuro)
    */
    'resolucion_tienda' => env('PLATAFORMA_RESOLUCION_TIENDA', 'segmento'),
    'dominio_base' => env('PLATAFORMA_DOMINIO_BASE'),

    /*
    | Direcciones que una tienda no puede usar como slug porque chocan con
    | rutas de la aplicación o pueden confundir a los compradores.
    */
    'slugs_reservados' => [
        'admin', 'administracion', 'api', 'app', 'ayuda', 'build', 'carrito', 'checkout', 'cliente',
        'clientes', 'contacto', 'cuenta', 'ingresar', 'login', 'panel', 'plataforma', 'precios',
        'registro', 'salir', 'soporte', 'storage', 'tienda', 'tiendas', 'up', 'webhook', 'webhooks', 'www',
    ],

    /*
    | Minutos que el catálogo público de una tienda vive en caché. Editar el
    | catálogo o cambiar el stock lo invalida antes; 0 lo desactiva.
    */
    'cache_vitrina_minutos' => (int) env('PLATAFORMA_CACHE_VITRINA_MINUTOS', 10),

    /*
    | Minutos que un pedido puede seguir PENDIENTE antes de que la tarea
    | pedidos:liberar-vencidos lo cancele y devuelva su stock. Hasta que la
    | fase 5 confirme pagos en línea, el plazo es amplio (48 horas) para dar
    | tiempo a transferencias y pagos contra entrega coordinados por el comercio.
    */
    'minutos_pedido_pendiente' => (int) env('PLATAFORMA_MINUTOS_PEDIDO_PENDIENTE', 2880),

    /*
    | Días que vale el enlace firmado con el que el comprador consulta su pedido.
    */
    'dias_enlace_pedido' => (int) env('PLATAFORMA_DIAS_ENLACE_PEDIDO', 30),

    /*
    | Unidades a partir de las cuales el tablero avisa que una variante tiene poco stock.
    */
    'stock_bajo' => (int) env('PLATAFORMA_STOCK_BAJO', 3),

    /*
    | Días que un pedido contra entrega puede seguir PENDIENTE antes de que la
    | campanita avise a la tienda. No vence solo (se cobra al entregar), así
    | que sin el aviso apartaría su stock para siempre.
    */
    'dias_aviso_contra_entrega' => (int) env('PLATAFORMA_DIAS_AVISO_CONTRA_ENTREGA', 3),

    /*
    | Horas sin actividad tras las que un carrito con productos recibe su único recordatorio.
    */
    'horas_carrito_abandonado' => (int) env('PLATAFORMA_HORAS_CARRITO_ABANDONADO', 24),

    /*
    | Origen del CDN de imágenes que la CSP permite. Solo ese, no todos.
    */
    'origen_imagenes' => env('PLATAFORMA_ORIGEN_IMAGENES', 'https://res.cloudinary.com'),

    /*
    | Límites de tasa de la vitrina, por minuto: por visitante (IP) y por tienda.
    | En producción se quedan en estos valores. La prueba de carga los sube
    | (docker-compose.carga.yml) porque sus 150 usuarios salen de una sola IP.
    */
    'limites' => [
        'busqueda_ip' => (int) env('PLATAFORMA_LIMITE_BUSQUEDA_IP', 30),
        'busqueda_tienda' => (int) env('PLATAFORMA_LIMITE_BUSQUEDA_TIENDA', 600),
        'checkout_ip' => (int) env('PLATAFORMA_LIMITE_CHECKOUT_IP', 10),
        'checkout_tienda' => (int) env('PLATAFORMA_LIMITE_CHECKOUT_TIENDA', 300),
        'carrito_ip' => (int) env('PLATAFORMA_LIMITE_CARRITO_IP', 60),
        'carrito_tienda' => (int) env('PLATAFORMA_LIMITE_CARRITO_TIENDA', 1200),
        // Inicios de sesión por minuto e IP (panel, plataforma y compradores). Solo la prueba de carga lo sube.
        'ingreso_ip' => (int) env('PLATAFORMA_LIMITE_INGRESO_IP', 10),
    ],

    /*
    | Empresas de paquetería que la tienda elige al despachar (también puede
    | escribir otra). El valor es la plantilla del enlace de rastreo, con {guia}
    | donde va el número de guía; null = sin rastreo en línea. Están vacías a
    | propósito: se llenan con la dirección que confirme cada empresa.
    */
    'transportistas' => [
        'Cargo Expreso' => null,
        'Guatex' => null,
        'Forza Delivery' => null,
        'Correos de Guatemala' => null,
        'Mensajería propia de la tienda' => null,
    ],

    /*
    | Campañas por correo. Todas las tiendas envían desde la misma cuenta de la
    | plataforma: el tope diario es de toda la plataforma (Gmail personal admite
    | unos 500 destinatarios al día; se deja margen para los correos de pedidos).
    | Lo que no cabe hoy sale al día siguiente. Por tienda, un máximo de
    | campañas al mes para que una sola no agote el tope de las demás.
    */
    'campanas' => [
        'tope_diario' => (int) env('CAMPANAS_TOPE_DIARIO', 400),
        'por_mes' => (int) env('CAMPANAS_POR_MES', 8),
        'lote' => 50,
    ],

];
