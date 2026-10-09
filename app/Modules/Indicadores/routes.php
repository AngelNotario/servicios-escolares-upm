<?php

use App\Core\Enums\Permiso;
use App\Modules\Indicadores\Http\Controllers\TableroController;
use Illuminate\Support\Facades\Route;

// Módulo 4 · Indicadores. Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('indicadores')
    ->name('indicadores.')
    ->middleware('permission:'.Permiso::IndicadoresVer->value)
    ->group(function () {
        Route::get('/', [TableroController::class, 'index'])->name('index');
    });
