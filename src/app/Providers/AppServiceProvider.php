<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // En desarrollo: detectar consultas N+1, atributos inexistentes y asignación masiva silenciosa.
        Model::shouldBeStrict(! $this->app->isProduction());

        Paginator::useBootstrapFive();

        // Proxies de confianza: se configuran en bootstrap/app.php (Cloudflare Tunnel del entorno UPM).

        // Vistas de autenticación propias (Bootstrap 5). El registro público está desactivado:
        // las cuentas las crea el administrador (config/fortify.php).
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn ($request) => view('auth.reset-password', ['request' => $request]));
    }
}
