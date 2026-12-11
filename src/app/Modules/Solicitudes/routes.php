<?php

use App\Core\Enums\Permiso;
use App\Modules\Solicitudes\Http\Controllers\ConstanciaAlumnoController;
use App\Modules\Solicitudes\Http\Controllers\DocumentosAlumnoController;
use App\Modules\Solicitudes\Http\Controllers\ReinscripcionAlumnoController;
use App\Modules\Solicitudes\Http\Controllers\SolicitudIngresoController;
use Illuminate\Support\Facades\Route;

Route::prefix('alumno')
    ->name('alumno.')
    ->middleware('permission:'.Permiso::TramitesCrear->value)
    ->group(function () {
        Route::get('/ingreso', [SolicitudIngresoController::class, 'create'])->name('ingreso.create');
        Route::post('/ingreso', [SolicitudIngresoController::class, 'store'])->middleware('throttle:10,1')->name('ingreso.store');
        Route::get('/documentos', [DocumentosAlumnoController::class, 'index'])->name('documentos.index');
        Route::post('/documentos', [DocumentosAlumnoController::class, 'store'])->middleware('throttle:20,1')->name('documentos.store');
        Route::get('/documentos/{documento}/archivo', [DocumentosAlumnoController::class, 'archivo'])->name('documentos.archivo');

        // Reinscripción y constancia de estudios (alumnos con matrícula).
        Route::get('/reinscripcion', [ReinscripcionAlumnoController::class, 'index'])->name('reinscripcion.index');
        Route::post('/reinscripcion', [ReinscripcionAlumnoController::class, 'store'])->middleware('throttle:10,1')->name('reinscripcion.store');
        Route::post('/reinscripcion/documentos', [ReinscripcionAlumnoController::class, 'documento'])->middleware('throttle:20,1')->name('reinscripcion.documento');
        Route::post('/constancias', [ConstanciaAlumnoController::class, 'store'])->middleware('throttle:10,1')->name('constancias.store');
        Route::get('/tramites/{tramite}/documento', [ConstanciaAlumnoController::class, 'descargar'])->name('tramites.documento');
    });
