<?php

use App\Core\Enums\Permiso;
use App\Modules\Administracion\Http\Controllers\CatalogoController;
use Illuminate\Support\Facades\Route;

// Configuración / administración de catálogos (ADR-007). Se carga con web + auth (ModulesServiceProvider).
Route::prefix('admin')
    ->name('admin.')
    ->middleware('permission:'.Permiso::CatalogosAdministrar->value)
    ->group(function () {
        Route::get('/', [CatalogoController::class, 'panel'])->name('panel');
        Route::get('/{catalogo}', [CatalogoController::class, 'index'])->name('catalogos.index');
        Route::get('/{catalogo}/nuevo', [CatalogoController::class, 'create'])->name('catalogos.create');
        Route::post('/{catalogo}', [CatalogoController::class, 'store'])->name('catalogos.store');
        Route::get('/{catalogo}/{id}/editar', [CatalogoController::class, 'edit'])->whereNumber('id')->name('catalogos.edit');
        Route::put('/{catalogo}/{id}', [CatalogoController::class, 'update'])->whereNumber('id')->name('catalogos.update');
    });
