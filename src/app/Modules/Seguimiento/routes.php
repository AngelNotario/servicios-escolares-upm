<?php

use App\Core\Enums\Permiso;
use App\Modules\Seguimiento\Http\Controllers\HistorialAcademicoController;
use App\Modules\Seguimiento\Http\Controllers\PanelAlumnoController;
use App\Modules\Seguimiento\Http\Controllers\PerfilController;
use App\Modules\Seguimiento\Http\Controllers\TramitesAlumnoController;
use Illuminate\Support\Facades\Route;

// Módulo 3 · Seguimiento (portal del alumno). Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('alumno')
    ->name('alumno.')
    ->middleware('permission:'.Permiso::TramitesVerPropios->value)
    ->group(function () {
        Route::get('/', PanelAlumnoController::class)->name('panel');
        Route::get('/perfil', PerfilController::class)->name('perfil');
        Route::get('/historial', HistorialAcademicoController::class)->name('historial');

        Route::get('/tramites', [TramitesAlumnoController::class, 'index'])->name('tramites.index');
        Route::get('/tramites/{tramite}', [TramitesAlumnoController::class, 'show'])->name('tramites.show');
        Route::post('/tramites/{tramite}/completar', [TramitesAlumnoController::class, 'completar'])
            ->middleware('permission:'.Permiso::TramitesCompletarInformacion->value)
            ->name('tramites.completar');
        Route::get('/tramites/{tramite}/comprobante', [TramitesAlumnoController::class, 'comprobante'])->name('tramites.comprobante');
    });
