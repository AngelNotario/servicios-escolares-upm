<?php

namespace App\Modules\Seguimiento\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Módulo 3 · Historial académico del alumno (solo lectura): sus materias, calificaciones,
 * créditos y situación. Basado en «Mi historial académico» del demo v4 del equipo.
 */
class HistorialAcademicoController extends Controller
{
    public function __invoke(Request $request): View
    {
        $personaId = $request->user()->persona_id;

        $alumno = $personaId
            ? DB::table('alumnos as a')
                ->join('carreras as c', 'c.id', '=', 'a.carrera_id')
                ->join('planes_estudio as pl', 'pl.id', '=', 'a.plan_estudio_id')
                ->where('a.persona_id', $personaId)
                ->select('a.id', 'a.matricula', 'a.cuatrimestre_actual', 'a.situacion_academica', 'a.creditos_acumulados', 'a.reprobadas_acumuladas', 'c.nombre as carrera', 'pl.total_creditos as creditos_totales')
                ->first()
            : null;

        $materias = $alumno
            ? DB::table('inscripciones_materia as i')
                ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
                ->join('materias as m', 'm.id', '=', 'g.materia_id')
                ->join('periodos as pe', 'pe.id', '=', 'g.periodo_id')
                ->where('i.alumno_id', $alumno->id)
                ->select('pe.nombre as periodo', 'pe.fecha_inicio', 'm.clave', 'm.nombre', 'm.creditos', 'm.cuatrimestre', 'i.calificacion_final', 'i.estado', 'i.tipo')
                ->orderByDesc('pe.fecha_inicio')->orderBy('m.cuatrimestre')->orderBy('m.nombre')
                ->get()
                ->groupBy('periodo')
            : collect();

        return view('modules.seguimiento.historial', compact('alumno', 'materias'));
    }
}
