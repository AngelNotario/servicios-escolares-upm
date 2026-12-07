<?php

use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Agrega el rol docente y los permisos calificaciones.capturar, calificaciones.ver y
 * bitacoras.ver (doc 06). Vuelve a sincronizar roles y permisos con el enum Rol para que el
 * despliegue automático los aplique sin comandos. Idempotente; en las pruebas no corre.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new RolesPermisosSeeder)->run();
    }

    public function down(): void
    {
        // Roles y permisos no se borran al revertir: puede haber usuarios que ya los tengan.
    }
};
