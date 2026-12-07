<?php

namespace App\Modules\Indicadores\Http\Controllers;

use App\Core\Enums\EstadoTramite;
use App\Http\Controllers\Controller;
use App\Models\Documento;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/**
 * Módulo 4 · Tablero de indicadores (primera versión, del demo v3/v4 del equipo).
 * Consultas directas a las tablas del sistema, sin captura adicional (doc 10). Cuando el área
 * valide la lista oficial de indicadores (P5), las cifras pasan a tablas de resumen precalculadas
 * por la tarea programada (ADR-006).
 */
class TableroController extends Controller
{
    public function index(): View
    {
        $totales = [
            'Solicitudes de ingreso' => DB::table('preregistros')->count(),
            'Alumnos' => DB::table('alumnos')->count(),
            'Documentos recibidos' => DB::table('documentos')->count(),
            'Alertas abiertas' => DB::table('alertas')->where('estado', 'abierta')->count(),
        ];

        $tramites = DB::table('tramites')->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->pluck('total', 'estado');
        $tramitesPorEstado = collect(EstadoTramite::cases())
            ->map(fn (EstadoTramite $e) => ['estado' => $e, 'total' => (int) ($tramites[$e->value] ?? 0)]);

        $documentos = DB::table('documentos')->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->pluck('total', 'estado');
        $documentosPorEstado = collect(Documento::ESTADOS)
            ->map(fn (array $info, string $clave) => ['etiqueta' => $info[0], 'color' => $info[1], 'total' => (int) ($documentos[$clave] ?? 0)]);

        $situaciones = DB::table('alumnos')->select('situacion_academica', DB::raw('count(*) as total'))->groupBy('situacion_academica')->pluck('total', 'situacion_academica');

        $alertas = DB::table('alertas as al')
            ->leftJoin('alumnos as a', 'a.id', '=', 'al.alumno_id')
            ->where('al.estado', 'abierta')
            ->select('al.tipo', 'al.severidad', 'al.mensaje', 'al.created_at', 'a.matricula')
            ->orderByRaw("case al.severidad when 'critica' then 0 when 'aviso' then 1 else 2 end")
            ->orderByDesc('al.id')
            ->limit(8)
            ->get();

        $alumnos = DB::table('alumnos as a')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->join('carreras as c', 'c.id', '=', 'a.carrera_id')
            ->select('a.matricula', 'p.nombres', 'p.primer_apellido', 'c.nombre as carrera', 'a.creditos_acumulados', 'a.reprobadas_acumuladas', 'a.situacion_academica')
            ->orderBy('a.matricula')
            ->paginate(12);

        return view('modules.indicadores.index', compact('totales', 'tramitesPorEstado', 'documentosPorEstado', 'situaciones', 'alertas', 'alumnos'));
    }
}
