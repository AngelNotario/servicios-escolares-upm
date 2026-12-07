<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\InstalacionController;
use App\Http\Controllers\OfertaController;
use Illuminate\Support\Facades\Route;

// Rutas de autenticación: las registra Fortify (login, logout, recuperar contraseña).
// Rutas de cada módulo: app/Modules/<Modulo>/routes.php (ModulesServiceProvider).

// Portada pública del entorno de pruebas (la mantiene el responsable del repo).
Route::view('/', 'home')->name('portada');

// Oferta educativa, convocatoria vigente y formatos oficiales (pública; datos de /admin).
Route::get('/oferta', OfertaController::class)->name('oferta');

// Primera configuración: crear el administrador inicial (solo mientras no exista ninguno).
Route::middleware('guest')->group(function () {
    Route::get('/instalacion', [InstalacionController::class, 'create'])->name('instalacion');
    Route::post('/instalacion', [InstalacionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/inicio', InicioController::class)->name('inicio');
});
