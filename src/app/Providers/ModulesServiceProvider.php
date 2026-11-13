<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registra las rutas de cada módulo (app/Modules/<Modulo>/routes.php) con middleware web + auth.
 * Cada routes.php define su propio prefijo y nombre (validacion.*, documentos.*, indicadores.*).
 * Las rutas públicas (p. ej. /verificar) van en routes/web.php.
 */
class ModulesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $archivos = glob(app_path('Modules/*/routes.php')) ?: [];

        foreach ($archivos as $archivo) {
            Route::middleware(['web', 'auth'])->group($archivo);
        }
    }
}
