<?php

namespace Tests\Feature\Academico;

use App\Core\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos académicos FICTICIOS mínimos: un plan con dos materias (6 y 4 créditos), un grupo por
 * materia del docente con el acta ordinaria abierta y un alumno inscrito en ambas.
 */
trait ConDatosAcademicos
{
    protected User $docente;

    protected User $alumnoUsuario;

    protected int $alumnoId;

    /** @var list<int> */
    protected array $inscripciones = [];

    /** @var list<int> */
    protected array $grupos = [];

    protected function prepararAcademico(?string $escalaMaxima = null, ?string $minima = null): void
    {
        $t = now();
        $this->parametro('escala_calificacion_maxima', $escalaMaxima, 'decimal');
        $this->parametro('calificacion_minima_aprobatoria', $minima, 'decimal');
        $this->parametro('max_reprobadas_acumuladas', '4', 'entero');
        $this->parametro('umbral_riesgo_reprobadas', null, 'entero');

        $modalidad = DB::table('modalidades')->insertGetId(['clave' => 'escolarizada', 'nombre' => 'Escolarizada', 'created_at' => $t, 'updated_at' => $t]);
        $carrera = DB::table('carreras')->insertGetId(['clave' => 'T-ING', 'nombre' => 'Ingeniería de prueba', 'created_at' => $t, 'updated_at' => $t]);
        $plan = DB::table('planes_estudio')->insertGetId(['carrera_id' => $carrera, 'clave' => 'T-2024', 'nombre' => 'Plan de prueba', 'vigente_desde' => '2024-01-01', 'total_cuatrimestres' => 10, 'total_creditos' => 100, 'created_at' => $t, 'updated_at' => $t]);
        $periodo = DB::table('periodos')->insertGetId(['clave' => 'T-2026-3', 'nombre' => 'Sep–Dic 2026', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2026-12-15', 'created_at' => $t, 'updated_at' => $t]);

        $this->docente = $this->usuarioCon(Rol::Docente);
        $this->alumnoUsuario = $this->usuarioCon(Rol::Alumno);
        $persona = DB::table('personas')->insertGetId(['uuid' => (string) Str::uuid(), 'nombres' => 'Ana', 'primer_apellido' => 'Prueba', 'created_at' => $t, 'updated_at' => $t]);
        $this->alumnoUsuario->forceFill(['persona_id' => $persona])->save();
        $this->alumnoId = DB::table('alumnos')->insertGetId(['persona_id' => $persona, 'matricula' => 'T0001', 'carrera_id' => $carrera, 'plan_estudio_id' => $plan, 'modalidad_id' => $modalidad, 'periodo_ingreso_id' => $periodo, 'created_at' => $t, 'updated_at' => $t]);

        foreach ([['T-101', 'Programación de prueba', 6], ['T-102', 'Cálculo de prueba', 4]] as [$clave, $nombre, $creditos]) {
            $materia = DB::table('materias')->insertGetId(['plan_estudio_id' => $plan, 'clave' => $clave, 'nombre' => $nombre, 'cuatrimestre' => 1, 'creditos' => $creditos, 'created_at' => $t, 'updated_at' => $t]);
            $grupo = DB::table('grupos')->insertGetId(['periodo_id' => $periodo, 'materia_id' => $materia, 'clave' => 'A', 'docente_id' => $this->docente->id, 'modalidad_id' => $modalidad, 'created_at' => $t, 'updated_at' => $t]);
            DB::table('actas')->insert(['grupo_id' => $grupo, 'tipo' => 'ordinaria', 'estado' => 'abierta', 'created_at' => $t, 'updated_at' => $t]);
            $this->grupos[] = $grupo;
            $this->inscripciones[] = DB::table('inscripciones_materia')->insertGetId(['alumno_id' => $this->alumnoId, 'grupo_id' => $grupo, 'estado' => 'en_curso', 'created_at' => $t, 'updated_at' => $t]);
        }
    }

    protected function parametro(string $clave, ?string $valor, string $tipo): void
    {
        DB::table('parametros_academicos')->updateOrInsert(
            ['clave' => $clave, 'plan_estudio_id' => null, 'vigente_desde_periodo_id' => null],
            ['tipo' => $tipo, 'valor' => $valor, 'descripcion' => $clave, 'confirmado' => false, 'created_at' => now(), 'updated_at' => now()],
        );
    }
}
