<?php

namespace Tests;

use App\Core\Enums\Rol;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las vistas usan @vite; en pruebas no hace falta el build de assets.
        $this->withoutVite();
    }

    /** Crea un usuario con el rol indicado (siembra roles y permisos si hace falta). */
    protected function usuarioCon(Rol $rol): User
    {
        $this->seed(RolesPermisosSeeder::class);

        $usuario = User::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }
}
