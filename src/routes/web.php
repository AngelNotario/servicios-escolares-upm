<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\InstalacionController;
use App\Http\Controllers\OfertaController;
use App\Http\Controllers\VerificacionController;
use Illuminate\Support\Facades\Route;

// Rutas de autenticación: las registra Fortify (login, logout, recuperar contraseña).
// Rutas de cada módulo: app/Modules/<Modulo>/routes.php (ModulesServiceProvider).

// Portada pública del entorno de pruebas (la mantiene el responsable del repo).
Route::view('/', 'home')->name('portada');

// Oferta educativa, convocatoria vigente y formatos oficiales (pública; datos de /admin).
Route::get('/oferta', OfertaController::class)->name('oferta');

// Verificación pública de documentos emitidos (código QR o PDF).
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/verificar', [VerificacionController::class, 'formulario'])->name('verificar');
    Route::post('/verificar', [VerificacionController::class, 'buscar'])->name('verificar.buscar');
    Route::post('/verificar/archivo', [VerificacionController::class, 'archivo'])->name('verificar.archivo');
    Route::get('/verificar/{codigo}', [VerificacionController::class, 'mostrar'])->name('verificar.mostrar');
});

// Primera configuración: crear el administrador inicial (solo mientras no exista ninguno).
Route::middleware('guest')->group(function () {
    Route::get('/instalacion', [InstalacionController::class, 'create'])->name('instalacion');
    Route::post('/instalacion', [InstalacionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/inicio', InicioController::class)->name('inicio');
});
