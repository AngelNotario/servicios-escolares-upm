<?php

use App\Core\Enums\Permiso;
use App\Modules\ValidacionAcademica\Http\Controllers\BandejaController;
use Illuminate\Support\Facades\Route;

// Módulo 2 · Validación académica. Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('validacion')
    ->name('validacion.')
    ->middleware('permission:'.Permiso::TramitesTomarRevision->value.'|'.Permiso::TramitesValidar->value)
    ->group(function () {
        Route::get('/', [BandejaController::class, 'index'])->name('index');
    });
