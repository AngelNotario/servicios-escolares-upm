<?php

namespace App\Modules\Academico\Http\Controllers;

use App\Core\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Modules\Academico\Services\CalificacionService;
use App\Modules\Academico\Services\ParametrosAcademicos;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gestión académica (doc 13): el docente captura las calificaciones de sus grupos;
 * control escolar y secretaría académica consultan materias y reinscripciones.
 * Basado en la pantalla «Académico» del demo v4 del equipo.
 */
class AcademicoController extends Controller
{
    public function index(Request $request, ParametrosAcademicos $parametros): View
    {
        $usuario = $request->user();

        if ($usuario->can(Permiso::CalificacionesCapturar->value)) {
            return $this->portalDocente($request, $parametros);
        }

        abort_unless($usuario->can(Permiso::CalificacionesVer->value), 403);

        return $this->consultaPersonal($request);
    }

    public function calificar(Request $request, int $inscripcion, CalificacionService $servicio): RedirectResponse
    {
        $datos = $request->validate(['calificacion' => ['required', 'numeric', 'min:0', 'max:100']]);
        // El valor exacto (0 o de 7 a 10, un decimal) lo valida CalificacionService.

        $resultado = $servicio->capturar($inscripcion, (float) $datos['calificacion'], $request->user(), $request->ip());

        return back()->with('status', 'Calificación guardada: materia '.str_replace('_', ' ', $resultado['estado'])
            .'; situación del alumno: '.str_replace('_', ' ', $resultado['situacion']).'.');
    }

    private function portalDocente(Request $request, ParametrosAcademicos $parametros): View
    {
        $grupos = DB::table('grupos as g')
            ->join('materias as m', 'm.id', '=', 'g.materia_id')
            ->join('periodos as pe', 'pe.id', '=', 'g.periodo_id')
            ->leftJoin('actas as ac', function ($j) {
                $j->on('ac.grupo_id', '=', 'g.id')->where('ac.tipo', 'ordinaria');
            })
            ->where('g.docente_id', $request->user()->id)
            ->select('g.id', 'g.clave', 'm.nombre as materia', 'm.clave as materia_clave', 'pe.nombre as periodo', 'ac.estado as acta')
            ->orderByDesc('pe.fecha_inicio')->orderBy('m.nombre')->orderBy('g.clave')
            ->get();

        $grupoId = $request->integer('grupo') ?: (int) ($grupos->firstWhere('acta', 'abierta')->id ?? $grupos->first()->id ?? 0);
        $grupo = $grupos->firstWhere('id', $grupoId);

        $alumnos = $grupo
            ? DB::table('inscripciones_materia as i')
                ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
                ->join('personas as p', 'p.id', '=', 'a.persona_id')
                ->where('i.grupo_id', $grupo->id)
                ->select('i.id', 'a.matricula', 'p.nombres', 'p.primer_apellido', 'p.segundo_apellido', 'i.calificacion_final', 'i.estado')
                ->selectSub(fn ($q) => $q->from('correcciones_calificacion as co')->join('calificaciones as c', 'c.id', '=', 'co.calificacion_id')
                    ->whereColumn('c.inscripcion_materia_id', 'i.id')->whereIn('co.estado', ['solicitada', 'autorizada'])->limit(1)->select('co.estado'), 'correccion')
                ->orderBy('p.primer_apellido')->orderBy('p.nombres')
                ->get()
            : collect();

        return view('modules.academico.docente', [
            'grupos' => $grupos,
            'grupo' => $grupo,
            'alumnos' => $alumnos,
            'escalaDefinida' => $parametros->escalaDefinida(),
            'maxima' => $parametros->numero('escala_calificacion_maxima'),
            'minima' => $parametros->numero('calificacion_minima_aprobatoria'),
        ]);
    }

    private function consultaPersonal(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));

        $inscripciones = DB::table('inscripciones_materia as i')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('materias as m', 'm.id', '=', 'g.materia_id')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->leftJoin('actas as ac', function ($j) {
                $j->on('ac.grupo_id', '=', 'g.id')->where('ac.tipo', 'ordinaria');
            })
            ->when($busqueda !== '', function ($q) use ($busqueda) {
                $q->where(function ($w) use ($busqueda) {
                    $w->where('a.matricula', 'ilike', "%{$busqueda}%")
                        ->orWhereRaw("concat_ws(' ', p.nombres, p.primer_apellido, p.segundo_apellido) ilike ?", ["%{$busqueda}%"]);
                });
            })
            ->select('i.id', 'a.matricula', 'p.nombres', 'p.primer_apellido', 'm.nombre as materia', 'm.creditos', 'g.clave as grupo', 'i.calificacion_final', 'i.estado', 'ac.estado as acta')
            ->orderBy('a.matricula')->orderBy('m.nombre')
            ->paginate(25)
            ->withQueryString();

        $reinscripciones = DB::table('reinscripciones as r')
            ->join('alumnos as a', 'a.id', '=', 'r.alumno_id')
            ->join('periodos as pe', 'pe.id', '=', 'r.periodo_id')
            ->select('a.matricula', 'r.cuatrimestre', 'r.estado', 'pe.nombre as periodo')
            ->orderByDesc('r.id')
            ->limit(25)
            ->get();

        return view('modules.academico.consulta', compact('inscripciones', 'reinscripciones', 'busqueda'));
    }
}
