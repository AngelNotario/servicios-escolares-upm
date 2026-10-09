<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesPermisosSeeder::class);

        if (app()->environment('local')) {
            $this->call(UsuariosDemoSeeder::class);
        }

        // TODO(levantamiento S1-01): CatalogoTramitesSeeder cuando el catálogo esté acordado.
    }
}
