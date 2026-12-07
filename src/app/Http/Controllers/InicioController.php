<?php

namespace App\Http\Controllers;

use App\Core\Enums\Permiso;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InicioController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();

        // Docentes van directo a la captura de calificaciones.
        if ($usuario->can(Permiso::CalificacionesCapturar->value) && ! $usuario->can(Permiso::TramitesVerTodos->value)) {
            return redirect()->route('academico.index');
        }

        // Alumnos y aspirantes van directo a su portal.
        if ($usuario->can(Permiso::TramitesVerPropios->value) && ! $usuario->can(Permiso::TramitesVerTodos->value)) {
            return redirect()->route('alumno.panel');
        }

        return view('inicio');
    }
}
