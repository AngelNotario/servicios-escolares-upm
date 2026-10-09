<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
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

        // S2-02: la app vive detrás del proxy institucional que termina TLS.
        $proxies = (string) config('escolares.proxies_confiables');
        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Vistas de autenticación propias (Bootstrap 5). El registro público está desactivado:
        // las cuentas las crea el administrador (config/fortify.php).
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn ($request) => view('auth.reset-password', ['request' => $request]));
    }
}
