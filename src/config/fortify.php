<?php

use Laravel\Fortify\Features;

/*
| Configuración de Fortify para Servicios Escolares (S2-05).
| - Sin registro público: el administrador (DII) crea las cuentas.
| - Recuperación de contraseña por correo institucional.
| - 2FA queda para una iteración posterior (requiere vistas de reto y confirmación).
*/

return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    'home' => '/inicio',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],

    'views' => true,

    'features' => [
        Features::resetPasswords(),
        Features::updatePasswords(),
    ],

];
