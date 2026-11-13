<?php

namespace App\Modules\Seguimiento\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Preregistro;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Módulo 3 · Perfil de ingreso y credencial digital (prototipo: html/perfil.html).
 * La credencial se muestra solo cuando la persona ya es alumno (tiene matrícula); en el
 * prototipo la aceptación era una simulación en el navegador.
 */
class PerfilController extends Controller
{
    public function __invoke(Request $request): View
    {
        $persona = $request->user()->persona?->load('alumno.carrera', 'alumno.modalidad');

        return view('modules.seguimiento.perfil', [
            'usuario' => $request->user(),
            'persona' => $persona,
            'preregistro' => $persona
                ? Preregistro::query()->where('persona_id', $persona->id)->with(['carrera', 'modalidad', 'convocatoria.periodo'])->latest('id')->first()
                : null,
            'alumno' => $persona?->alumno,
        ]);
    }
}
