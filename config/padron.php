<?php

return [

    /*
    | Datos del alumno (ADR-005). Desde el 22/10/2026 se trabaja con UNA sola base:
    | db   = tablas de la base del sistema (alumnos, personas, calificaciones…)
    | fake = datos ficticios en memoria (pruebas)
    */
    'driver' => env('PADRON_DRIVER', 'db'),

    /*
    | Solo si en el futuro los datos del alumno se separan en otra base: true usa la conexión
    | «padron» de abajo; false (por defecto) usa la conexión principal del sistema.
    */
    'conexion_separada' => (bool) env('PADRON_CONEXION_SEPARADA', false),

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
