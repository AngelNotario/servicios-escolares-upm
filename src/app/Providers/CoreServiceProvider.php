<?php

namespace App\Providers;

use App\Core\Contracts\EmisionDocumentoContract;
use App\Core\Contracts\PadronAlumnosContract;
use App\Core\Padron\FakePadronAlumnos;
use App\Core\Padron\PadronAlumnosBaseDatos;
use App\Core\Services\FolioService;
use App\Core\Services\TramiteEstadoService;
use App\Modules\Documentos\Services\EmisionDocumentoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Conexión opcional para el día que los datos del alumno vivan en otra base (ADR-005).
        config(['database.connections.padron' => config('padron.conexion')]);

        // Conexión con el usuario dueño del esquema, solo para migraciones y particiones en producción (S2-03).
        if (config('escolares.db_migraciones.username')) {
            config(['database.connections.pgsql_migraciones' => array_merge(
                (array) config('database.connections.pgsql'),
                (array) config('escolares.db_migraciones'),
            )]);
        }

        $this->app->singleton(FolioService::class);
        $this->app->singleton(TramiteEstadoService::class);
        $this->app->bind(EmisionDocumentoContract::class, EmisionDocumentoService::class);

        $this->app->singleton(PadronAlumnosContract::class, function () {
            if (config('padron.driver') === 'fake') {
                return new FakePadronAlumnos;
            }

            // ADR-005: hoy una sola base → conexión principal.
            return new PadronAlumnosBaseDatos(DB::connection(config('padron.conexion_separada') ? 'padron' : null));
        });
    }
}
