<?php

use App\Core\Enums\Permiso;
use App\Modules\Academico\Http\Controllers\AcademicoController;
use App\Modules\Academico\Http\Controllers\GestionAcademicaController;
use Illuminate\Support\Facades\Route;

Route::prefix('academico')
    ->name('academico.')
    ->middleware('permission:'.Permiso::CalificacionesCapturar->value.'|'.Permiso::CalificacionesVer->value)
    ->group(function () {
        Route::get('/', [AcademicoController::class, 'index'])->name('index');
        Route::post('/inscripciones/{inscripcion}/calificacion', [AcademicoController::class, 'calificar'])
            ->whereNumber('inscripcion')
            ->middleware(['permission:'.Permiso::CalificacionesCapturar->value, 'throttle:60,1'])
            ->name('calificar');

        // Cierre de actas (Servicios Escolares).
        Route::get('/actas', [GestionAcademicaController::class, 'actas'])->name('actas');
        Route::post('/actas/{acta}/cerrar', [GestionAcademicaController::class, 'cerrar'])->whereNumber('acta')
            ->middleware('permission:'.Permiso::ActasCerrar->value)->name('actas.cerrar');

        // Corrección después del cierre: docente solicita → SAC autoriza → Servicios Escolares aplica.
        Route::get('/correcciones', [GestionAcademicaController::class, 'correcciones'])->name('correcciones');
        Route::post('/inscripciones/{inscripcion}/correccion', [GestionAcademicaController::class, 'solicitar'])->whereNumber('inscripcion')
            ->middleware(['permission:'.Permiso::CorreccionesSolicitar->value, 'throttle:30,1'])->name('correcciones.solicitar');
        Route::post('/correcciones/{correccion}/resolver', [GestionAcademicaController::class, 'resolver'])->whereNumber('correccion')
            ->middleware('permission:'.Permiso::CorreccionesAutorizar->value)->name('correcciones.resolver');
        Route::post('/correcciones/{correccion}/aplicar', [GestionAcademicaController::class, 'aplicar'])->whereNumber('correccion')
            ->middleware('permission:'.Permiso::CorreccionesAplicar->value)->name('correcciones.aplicar');

        // Alumnos no promovidos (adeudan 4 asignaturas): baja o repetir cuatrimestre.
        Route::get('/situacion', [GestionAcademicaController::class, 'situacion'])->name('situacion');
        Route::post('/alumnos/{alumno}/resolucion', [GestionAcademicaController::class, 'resolverSituacion'])->whereNumber('alumno')
            ->middleware('permission:'.Permiso::SituacionResolver->value)->name('situacion.resolver');
    });
