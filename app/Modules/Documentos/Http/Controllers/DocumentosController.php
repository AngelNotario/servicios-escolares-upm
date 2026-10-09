<?php

namespace App\Modules\Documentos\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Pantalla inicial del módulo 4 · Documentos y verificación. Contenido real: ver docs/03-plan-desarrollo.md.
 */
class DocumentosController extends Controller
{
    public function index(): View
    {
        return view('modules.documentos.index');
    }
}
