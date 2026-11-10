<?php

use Illuminate\Support\Facades\Route;

// Portada del entorno de pruebas. Los módulos se irán agregando como rutas
// propias (por ejemplo /alumnos) con su controlador y sus vistas.
Route::view('/', 'home')->name('inicio');
