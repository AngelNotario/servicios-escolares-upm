<?php

use App\Core\Enums\Permiso;
use App\Modules\Solicitudes\Http\Controllers\DocumentosAlumnoController;
use App\Modules\Solicitudes\Http\Controllers\SolicitudIngresoController;
use Illuminate\Support\Facades\Route;

// Módulo 1 · Solicitudes (portal del alumno). Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('alumno')
    ->name('alumno.')
    ->middleware('permission:'.Permiso::TramitesCrear->value)
    ->group(function () {
        Route::get('/ingreso', [SolicitudIngresoController::class, 'create'])->name('ingreso.create');
        Route::post('/ingreso', [SolicitudIngresoController::class, 'store'])->middleware('throttle:10,1')->name('ingreso.store');

        Route::get('/documentos', [DocumentosAlumnoController::class, 'index'])->name('documentos.index');
        Route::post('/documentos', [DocumentosAlumnoController::class, 'store'])->middleware('throttle:20,1')->name('documentos.store');
        Route::get('/documentos/{documento}/archivo', [DocumentosAlumnoController::class, 'archivo'])->name('documentos.archivo');
    });
