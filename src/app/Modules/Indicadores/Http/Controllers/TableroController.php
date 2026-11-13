<?php

namespace App\Modules\Indicadores\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Pantalla inicial del módulo 4 · Indicadores. Contenido real: ver docs/03-plan-desarrollo.md.
 */
class TableroController extends Controller
{
    public function index(): View
    {
        return view('modules.indicadores.index');
    }
}
