<?php

namespace App\Core\Padron;

use App\Core\Contracts\PadronAlumnosContract;
use App\Core\Dto\AlumnoPadron;
use App\Core\Dto\CalificacionPadron;
use App\Core\Enums\EstatusAcademico;
use Illuminate\Database\ConnectionInterface;

/**
 * Datos del alumno desde la base del sistema (ADR-005: una sola base, 22/10/2026).
 * Si algún día los datos del alumno se separan en otra base, solo cambia la conexión que recibe.
 */
class PadronAlumnosBaseDatos implements PadronAlumnosContract
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function alumnoPorMatricula(string $matricula): ?AlumnoPadron
    {
        $fila = $this->db->table('alumnos as a')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->join('carreras as c', 'c.id', '=', 'a.carrera_id')
            ->where('a.matricula', $matricula)
            ->first(['a.matricula', 'p.nombres', 'p.primer_apellido', 'p.segundo_apellido', 'p.curp', 'c.nombre as carrera', 'a.cuatrimestre_actual']);

        if ($fila === null) {
            return null;
        }

        return new AlumnoPadron(
            matricula: $fila->matricula,
            nombreCompleto: trim("{$fila->nombres} {$fila->primer_apellido} ".($fila->segundo_apellido ?? '')),
            carrera: $fila->carrera,
            cuatrimestre: (int) $fila->cuatrimestre_actual,
            curp: $fila->curp,
        );
    }

    public function calificaciones(string $matricula, string $periodo): array
    {
        return $this->db->table('inscripciones_materia as im')
            ->join('alumnos as a', 'a.id', '=', 'im.alumno_id')
            ->join('grupos as g', 'g.id', '=', 'im.grupo_id')
            ->join('periodos as pe', 'pe.id', '=', 'g.periodo_id')
            ->join('materias as m', 'm.id', '=', 'g.materia_id')
            ->where('a.matricula', $matricula)
            ->where('pe.clave', $periodo)
            ->orderBy('m.clave')
            ->get(['m.clave', 'm.nombre', 'im.calificacion_final', 'im.estado'])
            ->map(fn (object $f) => new CalificacionPadron(
                claveMateria: $f->clave,
                materia: $f->nombre,
                calificacion: $f->calificacion_final !== null ? (float) $f->calificacion_final : null,
                acreditada: in_array($f->estado, ['acreditada', 'regularizada'], true),
            ))
            ->values()
            ->all();
    }

    /**
     * TODO(levantamiento P10): el criterio oficial de promovido / no promovido sigue abierto.
     * Supuesto provisional, documentado en PadronAlumnosBaseDatosTest:
     * - reprobación acumulada o repite cuatrimestre → no promovido;
     * - regular, irregular o en riesgo → promovido (puede reinscribirse con materias pendientes).
     */
    public function estatusAcademico(string $matricula, string $periodo): EstatusAcademico
    {
        $situacion = $this->db->table('alumnos')->where('matricula', $matricula)->value('situacion_academica');

        return match ($situacion) {
            null => EstatusAcademico::SinDatos,
            'reprobacion_acumulada', 'repite_cuatrimestre' => EstatusAcademico::NoPromovido,
            default => EstatusAcademico::Promovido,
        };
    }
}
