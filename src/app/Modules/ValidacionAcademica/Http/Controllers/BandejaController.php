<?php

namespace App\Modules\ValidacionAcademica\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Pantalla inicial del módulo 2 · Validación académica. Contenido real: ver docs/03-plan-desarrollo.md.
 */
class BandejaController extends Controller
{
    public function index(): View
    {
        return view('modules.validacion.index');
    }
}
