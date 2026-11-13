<?php

use App\Core\Enums\Permiso;
use App\Modules\Documentos\Http\Controllers\DocumentosController;
use Illuminate\Support\Facades\Route;

// Módulo 4 · Documentos y verificación. Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('documentos')
    ->name('documentos.')
    ->middleware('permission:'.implode('|', [
        Permiso::DocumentosVerificar->value,
        Permiso::DocumentosEmitir->value,
        Permiso::DocumentosRevocar->value,
    ]))
    ->group(function () {
        Route::get('/', [DocumentosController::class, 'index'])->name('index');
        Route::get('/{documento}/archivo', [DocumentosController::class, 'archivo'])->name('archivo');
        Route::post('/{documento}/verificar', [DocumentosController::class, 'verificar'])
            ->middleware('permission:'.Permiso::DocumentosVerificar->value)
            ->name('verificar');
    });
