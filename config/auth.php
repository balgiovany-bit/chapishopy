<?php

use App\Models\AdministradorPlataforma;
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
    |   cliente    -> clientes                    Compradores (fase 3, vitrina)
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
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
