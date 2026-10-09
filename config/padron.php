<?php

return [

    /*
    | fake = datos ficticios (desarrollo/pruebas) · db = conexión real de solo lectura (S2-06)
    */
    'driver' => env('PADRON_DRIVER', 'fake'),

    'conexion' => [
        'driver' => 'pgsql',
        'host' => env('PADRON_DB_HOST', '127.0.0.1'),
        'port' => env('PADRON_DB_PORT', '5432'),
        'database' => env('PADRON_DB_DATABASE', ''),
        'username' => env('PADRON_DB_USERNAME', ''),
        'password' => env('PADRON_DB_PASSWORD', ''),
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'search_path' => env('PADRON_DB_SCHEMA', 'public'),
        'sslmode' => env('PADRON_DB_SSLMODE', 'prefer'),
    ],

];
