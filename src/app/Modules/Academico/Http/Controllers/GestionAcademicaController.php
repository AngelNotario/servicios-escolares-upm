<?php

namespace App\Modules\Academico\Http\Controllers;

use App\Core\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Modules\Academico\Services\GestionAcademicaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Cierre de actas, correcciones de calificación y resolución de la situación académica (doc 16).
 */
class GestionAcademicaController extends Controller
{
    public function actas(Request $request): View
    {
        abort_unless($request->user()->can(Permiso::CalificacionesVer->value), 403);
        $estado = $request->query('estado', 'abierta');

        $actas = DB::table('actas as a')
            ->join('grupos as g', 'g.id', '=', 'a.grupo_id')
            ->join('materias as m', 'm.id', '=', 'g.materia_id')
            ->join('periodos as pe', 'pe.id', '=', 'g.periodo_id')
            ->leftJoin('users as d', 'd.id', '=', 'g.docente_id')
            ->where('a.tipo', 'ordinaria')
            ->when(in_array($estado, ['abierta', 'cerrada'], true), fn ($q) => $q->where('a.estado', $estado))
            ->select('a.id', 'a.estado', 'a.cerrada_at', 'g.clave as grupo', 'm.nombre as materia', 'pe.nombre as periodo', 'd.name as docente')
            ->selectSub(fn ($q) => $q->from('inscripciones_materia')->whereColumn('grupo_id', 'g.id')->where('estado', '<>', 'baja')->selectRaw('count(*)'), 'inscritos')
            ->selectSub(fn ($q) => $q->from('inscripciones_materia')->whereColumn('grupo_id', 'g.id')->where('estado', '<>', 'baja')->whereNotNull('calificacion_final')->selectRaw('count(*)'), 'capturadas')
            ->orderByDesc('pe.fecha_inicio')->orderBy('m.nombre')->orderBy('g.clave')
            ->paginate(25)->withQueryString();

        return view('modules.academico.actas', compact('actas', 'estado'));
    }

    public function cerrar(Request $request, int $acta, GestionAcademicaService $servicio): RedirectResponse
    {
        $servicio->cerrarActa($acta, $request->user(), $request->ip());

        return back()->with('status', 'Acta cerrada. Desde ahora un cambio de calificación requiere el proceso de corrección.');
    }

    public function correcciones(Request $request): View
    {
        $usuario = $request->user();
        $soloPropias = ! $usuario->can(Permiso::CorreccionesAutorizar->value) && ! $usuario->can(Permiso::CorreccionesAplicar->value);
        abort_if($soloPropias && ! $usuario->can(Permiso::CorreccionesSolicitar->value), 403);

        $correcciones = DB::table('correcciones_calificacion as co')
            ->join('calificaciones as c', 'c.id', '=', 'co.calificacion_id')
            ->join('inscripciones_materia as i', 'i.id', '=', 'c.inscripcion_materia_id')
            ->join('alumnos as al', 'al.id', '=', 'i.alumno_id')
            ->join('personas as p', 'p.id', '=', 'al.persona_id')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('materias as m', 'm.id', '=', 'g.materia_id')
            ->join('users as s', 's.id', '=', 'co.solicitada_por')
            ->when($soloPropias, fn ($q) => $q->where('co.solicitada_por', $usuario->id))
            ->select('co.*', 'al.matricula', 'p.nombres', 'p.primer_apellido', 'm.nombre as materia', 'g.clave as grupo', 's.name as docente')
            ->orderByRaw("CASE co.estado WHEN 'solicitada' THEN 0 WHEN 'autorizada' THEN 1 ELSE 2 END")
            ->orderByDesc('co.created_at')
            ->paginate(25);

        return view('modules.academico.correcciones', compact('correcciones'));
    }

    public function solicitar(Request $request, int $inscripcion, GestionAcademicaService $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'calificacion' => ['required', 'numeric', 'min:0', 'max:100'],
            'motivo' => ['required', 'string', 'max:1000'],
        ]);
        $servicio->solicitarCorreccion($inscripcion, (float) $datos['calificacion'], $datos['motivo'], $request->user(), $request->ip());

        return back()->with('status', 'Corrección solicitada. Pasa a la Secretaría Académica para su visto bueno.');
    }

    public function resolver(Request $request, int $correccion, GestionAcademicaService $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'decision' => ['required', Rule::in(['autorizar', 'rechazar'])],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);
        $servicio->resolverCorreccion($correccion, $datos['decision'] === 'autorizar', $datos['motivo'] ?? null, $request->user(), $request->ip());

        return back()->with('status', $datos['decision'] === 'autorizar'
            ? 'Corrección autorizada. Servicios Escolares la aplicará.'
            : 'Corrección rechazada.');
    }

    public function aplicar(Request $request, int $correccion, GestionAcademicaService $servicio): RedirectResponse
    {
        $servicio->aplicarCorreccion($correccion, $request->user(), $request->ip());

        return back()->with('status', 'Corrección aplicada; se recalculó la situación del alumno.');
    }

    public function situacion(Request $request): View
    {
        abort_unless($request->user()->can(Permiso::CalificacionesVer->value), 403);

        $pendientes = DB::table('alumnos as a')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->join('carreras as c', 'c.id', '=', 'a.carrera_id')
            ->where('a.situacion_academica', 'reprobacion_acumulada')->where('a.estatus', 'activo')
            ->select('a.id', 'a.matricula', 'a.reprobadas_acumuladas', 'a.cuatrimestre_actual', 'p.nombres', 'p.primer_apellido', 'p.segundo_apellido', 'c.nombre as carrera')
            ->orderBy('a.matricula')->get();

        $resueltos = DB::table('casos_academicos as ca')
            ->join('alumnos as a', 'a.id', '=', 'ca.alumno_id')
            ->leftJoin('users as u', 'u.id', '=', 'ca.resuelto_por')
            ->where('ca.tipo', 'reprobacion_acumulada')->where('ca.estado', 'resuelto')
            ->select('a.matricula', 'ca.resolucion', 'ca.condiciones', 'ca.resuelto_at', 'u.name as resuelto_por')
            ->orderByDesc('ca.resuelto_at')->limit(20)->get();

        return view('modules.academico.situacion', compact('pendientes', 'resueltos'));
    }

    public function resolverSituacion(Request $request, int $alumno, GestionAcademicaService $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'resolucion' => ['required', Rule::in(['baja', 'repetir_cuatrimestre'])],
            'motivo' => ['required', 'string', 'max:1000'],
        ]);
        $servicio->resolverSituacion($alumno, $datos['resolucion'], $datos['motivo'], $request->user(), $request->ip());

        return back()->with('status', $datos['resolucion'] === 'baja' ? 'Baja registrada.' : 'El alumno repetirá el cuatrimestre.');
    }
}
