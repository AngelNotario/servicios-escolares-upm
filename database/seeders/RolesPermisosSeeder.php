<?php

namespace Database\Seeders;

use App\Core\Enums\Permiso;
use App\Core\Enums\Rol;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos de docs/06-roles-permisos.md (S1-04). Idempotente: se puede correr en cada despliegue.
 */
class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permiso::cases() as $permiso) {
            Permission::findOrCreate($permiso->value, 'web');
        }

        foreach (Rol::cases() as $rol) {
            Role::findOrCreate($rol->value, 'web')
                ->syncPermissions(array_map(fn (Permiso $p) => $p->value, $rol->permisos()));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
