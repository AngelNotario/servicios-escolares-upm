<?php

use App\Core\Enums\Permiso;
use App\Modules\Seguridad\Http\Controllers\BitacoraController;
use Illuminate\Support\Facades\Route;

// Seguridad y trazabilidad (doc 14). Se carga con middleware web + auth (ModulesServiceProvider).
Route::prefix('seguridad')
    ->name('seguridad.')
    ->middleware('permission:'.Permiso::BitacorasVer->value)
    ->group(function () {
        Route::get('/bitacora', [BitacoraController::class, 'index'])->name('bitacora');
    });
