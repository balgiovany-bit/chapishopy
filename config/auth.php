<?php

use App\Models\AdministradorPlataforma;
use App\Models\Cliente;
use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Guards
    |--------------------------------------------------------------------------
    |
    | Tres guards con tres tablas distintas a propósito. Nunca se unifican y un
    | usuario de un guard no puede autenticarse en otro.
    |
    |   web        -> users                       Dueño y empleados del comercio
    |   cliente    -> clientes                    Compradores; ámbito de la tienda de la URL
    |   plataforma -> administradores_plataforma  Administradores del SaaS
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'cliente' => [
            'driver' => 'session',
            'provider' => 'clientes',
        ],

        'plataforma' => [
            'driver' => 'session',
            'provider' => 'administradores_plataforma',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],

        // El ámbito de tienda filtra este proveedor: sin tienda activa no encuentra a nadie.
        'clientes' => [
            'driver' => 'eloquent',
            'model' => Cliente::class,
        ],

        'administradores_plataforma' => [
            'driver' => 'eloquent',
            'model' => AdministradorPlataforma::class,
        ],
    ],

    /*
    | Solo el panel de tiendas restablece contraseña por correo. Las cuentas de
    | plataforma se administran con "php artisan plataforma:crear-administrador".
    */
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],

        // Equipo de plataforma: misma tabla, pero la llave lleva el prefijo «plataforma:»
        // (AdministradorPlataforma::getEmailForPasswordReset), así que un enlace del panel
        // y uno de plataforma con el mismo correo no se pisan ni se sirven entre sí.
        'plataforma' => [
            'provider' => 'administradores_plataforma',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
