<?php

return [

    /*
    | Zona horaria del negocio. La app guarda en UTC (timestamptz); esta zona se usa
    | para el año del folio y para mostrar fechas.
    */
    'zona_horaria' => env('ESCOLARES_ZONA_HORARIA', 'America/Mexico_City'),

    'folio' => [
        'prefijo' => 'SE',
        'digitos' => 4,
    ],

    /*
    | Producción (S2-03): la app corre con un usuario sin permisos de DDL y las migraciones
    | con el dueño del esquema: php artisan migrate --database=pgsql_migraciones
    */
    'db_migraciones' => [
        'username' => env('DB_MIGRATION_USERNAME'),
        'password' => env('DB_MIGRATION_PASSWORD'),
    ],

    /*
    | Primera configuración desde el navegador (/instalacion): crea el administrador inicial
    | mientras no exista ninguno. Ponerla en false si se prefiere crearlo por consola.
    */
    'instalacion_web' => (bool) env('ESCOLARES_INSTALACION_WEB', true),
];
