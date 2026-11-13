<?php

namespace App\Modules\Seguimiento\Http\Controllers;

use App\Core\Enums\EstadoTramite;
use App\Core\Models\Tramite;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Preregistro;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Módulo 3 · Panel del alumno o aspirante: qué sigue, sus trámites y sus documentos.
 */
class PanelAlumnoController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        $persona = $usuario->persona;
        $preregistro = $persona
            ? Preregistro::query()->where('persona_id', $persona->id)->with(['carrera', 'modalidad'])->latest('id')->first()
            : null;

        $tramites = Tramite::query()->where('solicitante_id', $usuario->id)->with('tipo')->latest('id')->limit(5)->get();

        $documentos = $preregistro
            ? Documento::query()->where('origen_tipo', 'preregistro')->where('origen_id', $preregistro->id)
                ->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')
            : collect();

        return view('modules.seguimiento.panel', [
            'persona' => $persona,
            'preregistro' => $preregistro,
            'convocatoria' => Convocatoria::abierta(),
            'tramites' => $tramites,
            'pendientesDeInformacion' => $tramites->where('estado', EstadoTramite::EsperaInformacion)->count(),
            'documentos' => $documentos,
        ]);
    }
}
