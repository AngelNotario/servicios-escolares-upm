<?php

use App\Core\Enums\Permiso;
use App\Modules\ValidacionAcademica\Http\Controllers\BandejaController;
use App\Modules\ValidacionAcademica\Http\Controllers\PresencialController;
use Illuminate\Support\Facades\Route;

Route::prefix('validacion')
    ->name('validacion.')
    ->middleware('permission:'.Permiso::TramitesTomarRevision->value.'|'.Permiso::TramitesValidar->value)
    ->group(function () {
        Route::get('/', [BandejaController::class, 'index'])->name('index');
        Route::get('/presencial', [PresencialController::class, 'create'])
            ->middleware('permission:'.Permiso::TramitesCapturarPresencial->value)->name('presencial.create');
        Route::post('/presencial', [PresencialController::class, 'store'])
            ->middleware(['permission:'.Permiso::TramitesCapturarPresencial->value, 'throttle:30,1'])->name('presencial.store');
        Route::get('/tramites/{tramite}', [BandejaController::class, 'show'])->name('show');
        Route::post('/tramites/{tramite}/estado', [BandejaController::class, 'mover'])->middleware('throttle:60,1')->name('mover');
        Route::post('/tramites/{tramite}/emitir', [BandejaController::class, 'emitir'])
            ->middleware(['permission:'.Permiso::DocumentosEmitir->value, 'throttle:30,1'])->name('emitir');
        Route::post('/tramites/{tramite}/matricula', [BandejaController::class, 'matricula'])
            ->middleware(['permission:'.Permiso::TramitesValidar->value, 'throttle:30,1'])->name('matricula');
    });
