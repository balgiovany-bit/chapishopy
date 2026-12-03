<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Imágenes de producto. El secreto firma las subidas; nunca se registra ni se envía.
    // Dónde se guardan las fotos: vacío elige Cloudinary si tiene credenciales y,
    // si no, el volumen compartido ("local"). "simulado" no guarda nada (pruebas).
    'imagenes' => [
        'almacen' => env('IMAGENES_ALMACEN'),
    ],

    /*
     * Fotos libres de las tiendas de demostración. Solo la usa demo:fotos, una
     * vez y en desarrollo; las fotos quedan en el repositorio. Nunca en producción.
     */
    'pixabay' => [
        'llave' => env('PIXABAY_API_KEY'),
    ],

    'pexels' => [
        'llave' => env('PEXELS_API_KEY'),
    ],

    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
    ],

    /*
     * Ingreso del comprador con Google (Socialite). Una sola dirección de
     * retorno para toda la plataforma: es la que se registra en Google Cloud.
     * Sin client_id, el botón no aparece y las rutas responden 404.
     */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL'), '/').'/cuenta/google/retorno'),
    ],

];
