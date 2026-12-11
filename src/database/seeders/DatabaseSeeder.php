<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesPermisosSeeder::class);
        $this->call(CatalogosBaseSeeder::class);

        if (app()->environment('local')) {
            $this->call(UsuariosDemoSeeder::class);
            $this->call(DemoAcademicoSeeder::class);
            // Demostración (paquete v4 del equipo): 98 alumnos con calificaciones y 50 aspirantes con documentos.
            $this->call(DemoCalificacionesSeeder::class);
            $this->call(DemoExposicionSeeder::class);
            $this->call(DemoReinscripcionSeeder::class);
        }

        // TODO(levantamiento S1-01): CatalogoTramitesSeeder cuando el catálogo esté acordado.
    }
}
