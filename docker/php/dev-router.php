<?php

/**
 * Router para el servidor integrado de PHP en el entorno de desarrollo local.
 *
 * No se usa `php artisan serve` porque ese comando filtra las variables de
 * entorno del contenedor al arrancar el servidor hijo, y el compose de
 * desarrollo depende de ellas (DB_HOST=db, SESSION_DRIVER=file…). Aquí se lanza
 * `php -S` directo y este archivo hace de router: sirve los estáticos de
 * `public/` y todo lo demás entra por `public/index.php`.
 */
$public = '/var/www/html/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

if ($uri !== '/' && is_file($public.$uri)) {
    return false; // el servidor integrado entrega el archivo tal cual
}

require $public.'/index.php';
