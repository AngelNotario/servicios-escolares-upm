<?php

namespace App\Providers;

use App\Core\Contracts\PadronAlumnosContract;
use App\Core\Padron\FakePadronAlumnos;
use App\Core\Padron\PadronAlumnosBaseDatos;
use App\Core\Services\FolioService;
use App\Core\Services\TramiteEstadoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Conexión de solo lectura al padrón (S2-06).
        config(['database.connections.padron' => config('padron.conexion')]);

        // Conexión con el usuario dueño del esquema, solo para migraciones en producción (S2-03).
        if (config('escolares.db_migraciones.username')) {
            config(['database.connections.pgsql_migraciones' => array_merge(
                (array) config('database.connections.pgsql'),
                (array) config('escolares.db_migraciones'),
            )]);
        }

        $this->app->singleton(FolioService::class);
        $this->app->singleton(TramiteEstadoService::class);

        $this->app->singleton(PadronAlumnosContract::class, function () {
            return config('padron.driver') === 'db'
                ? new PadronAlumnosBaseDatos(DB::connection('padron'))
                : new FakePadronAlumnos;
        });
    }
}
