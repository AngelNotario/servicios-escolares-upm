<?php

namespace Database\Seeders;

use App\Core\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Un usuario ficticio por rol, SOLO para desarrollo local. Contraseña: password
 */
class UsuariosDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('UsuariosDemoSeeder no se ejecuta en producción.');
        }

        foreach (Rol::cases() as $rol) {
            $usuario = User::query()->firstOrCreate(
                ['email' => str_replace('_', '.', $rol->value).'@demo.test'],
                ['name' => 'Demo '.$rol->etiqueta(), 'password' => 'password'],
            );
            $usuario->syncRoles([$rol->value]);
        }
    }
}
