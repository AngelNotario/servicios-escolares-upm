<?php

namespace App\Services;

use App\Core\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Puesta en marcha sin comandos: mientras no exista ningún administrador, el sistema
 * permite crear el primero desde el navegador (/instalacion). En cuanto existe uno, la
 * pantalla deja de estar disponible.
 */
class Instalacion
{
    public function pendiente(): bool
    {
        if (! config('escolares.instalacion_web')) {
            return false;
        }

        try {
            if (! Schema::hasTable('roles')) {
                return false;
            }
        } catch (\Throwable) {
            return false; // sin base de datos todavía
        }

        // whereHas (no User::role()) para no fallar si el rol todavía no existe.
        return ! User::query()->whereHas('roles', fn ($q) => $q->where('name', Rol::Admin->value))->exists();
    }

    public function crearAdministrador(string $nombre, string $correo, string $contrasena): User
    {
        return DB::transaction(function () use ($nombre, $correo, $contrasena): User {
            // Bloqueo para que dos personas no creen el primer administrador a la vez.
            DB::table('roles')->where('name', Rol::Admin->value)->lockForUpdate()->first();

            if (! $this->pendiente()) {
                throw ValidationException::withMessages(['email' => 'El sistema ya tiene administrador.']);
            }

            Role::findOrCreate(Rol::Admin->value, 'web');

            $usuario = User::create(['name' => $nombre, 'email' => $correo, 'password' => $contrasena]);
            $usuario->assignRole(Rol::Admin->value);

            return $usuario;
        });
    }
}
