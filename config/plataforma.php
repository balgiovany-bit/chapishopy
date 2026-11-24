<?php

return [

    /*
    | Plan que recibe una tienda que se registra sola desde la página pública.
    */
    'plan_registro' => env('PLATAFORMA_PLAN_REGISTRO', 'emprendedor'),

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
    | Origen del CDN de imágenes que la CSP permite. Solo ese, no todos.
    */
    'origen_imagenes' => env('PLATAFORMA_ORIGEN_IMAGENES', 'https://res.cloudinary.com'),

];
