<?php

use App\Core\Enums\Permiso;
use App\Modules\Academico\Http\Controllers\AcademicoController;
use Illuminate\Support\Facades\Route;

// Académico: calificaciones y consulta (doc 13). Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('academico')
    ->name('academico.')
    ->middleware('permission:'.Permiso::CalificacionesCapturar->value.'|'.Permiso::CalificacionesVer->value)
    ->group(function () {
        Route::get('/', [AcademicoController::class, 'index'])->name('index');
        Route::post('/inscripciones/{inscripcion}/calificacion', [AcademicoController::class, 'calificar'])
            ->whereNumber('inscripcion')
            ->middleware(['permission:'.Permiso::CalificacionesCapturar->value, 'throttle:60,1'])
            ->name('calificar');
    });
