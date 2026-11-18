<?php

use Database\Seeders\CatalogosBaseSeeder;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Datos base del sistema: roles, permisos y catálogos (modalidades, tipos de documento,
 * parámetros académicos y métricas).
 *
 * Va como migración para que el despliegue automático los cargue solo, sin que nadie tenga
 * que correr comandos en el servidor. Los seeders son idempotentes: si ya existen, no duplica.
 * Cuando cambien roles o catálogos, se agrega otra migración que vuelva a llamarlos.
 *
 * En las pruebas no corre: cada prueba prepara sus propios datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new RolesPermisosSeeder)->run();
        (new CatalogosBaseSeeder)->setContainer(app())->run();
    }

    public function down(): void
    {
        // Datos de referencia: no se borran al revertir (otras tablas dependen de ellos).
    }
};
