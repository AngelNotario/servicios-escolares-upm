<?php

use App\Http\Controllers\InicioController;
use Illuminate\Support\Facades\Route;

// Rutas de autenticación: las registra Fortify (login, logout, recuperar contraseña).
// Rutas de cada módulo: app/Modules/<Modulo>/routes.php (ModulesServiceProvider).

// Portada pública del entorno de pruebas (la mantiene el responsable del repo).
Route::view('/', 'home')->name('portada');

Route::middleware('auth')->group(function () {
    Route::get('/inicio', InicioController::class)->name('inicio');
});
