<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academico\Services\SituacionAcademicaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Datos académicos FICTICIOS para la demostración (antes V4DemoSeeder y PanelDemoSeeder del
 * paquete v4 del equipo): 98 alumnos más (DEMO0003 a DEMO0100) en grupos «B» con el acta
 * abierta del docente demo, calificaciones, reinscripciones y alertas de ejemplo.
 *
 * Escala: si Servicios Escolares aún no la confirmó (P24), en LOCAL se registra una provisional
 * de 0 a 10 con mínima 6, marcada como no confirmada. En el servidor no se ejecuta.
 */
class DemoCalificacionesSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoCalificacionesSeeder solo se ejecuta en local.');
        }
        if (DB::table('alumnos')->where('matricula', 'DEMO0003')->exists()) {
            return;
        }

        $t = now();
        $this->escalaProvisional($t);

        $docente = User::query()->where('email', 'docente@demo.test')->firstOrFail();
        $base = DB::table('alumnos')->whereIn('matricula', ['DEMO0001', 'DEMO0002'])->orderBy('matricula')->get();
        if ($base->count() < 2) {
            throw new RuntimeException('Primero corre DemoAcademicoSeeder.');
        }
        $siguientePeriodo = DB::table('periodos')->where('clave', 'DEMO-2027-1')->value('id');
        $situacion = app(SituacionAcademicaService::class);
        $nombres = ['Ana', 'Luis', 'María', 'Carlos', 'Elena', 'Diego'];

        foreach (range(3, 100) as $i) {
            DB::transaction(function () use ($i, $base, $docente, $siguientePeriodo, $situacion, $nombres, $t) {
                $molde = $base[$i % 2];
                $persona = DB::table('personas')->insertGetId([
                    'uuid' => (string) Str::uuid(), 'nombres' => $nombres[$i % 6], 'primer_apellido' => 'Ejemplo '.$i,
                    'segundo_apellido' => 'Demo', 'sexo' => $i % 2 ? 'H' : 'M', 'created_at' => $t, 'updated_at' => $t,
                ]);
                $alumno = DB::table('alumnos')->insertGetId([
                    'persona_id' => $persona, 'matricula' => sprintf('DEMO%04d', $i), 'carrera_id' => $molde->carrera_id,
                    'plan_estudio_id' => $molde->plan_estudio_id, 'modalidad_id' => $molde->modalidad_id,
                    'sede_externa_id' => $molde->sede_externa_id, 'periodo_ingreso_id' => $molde->periodo_ingreso_id,
                    'created_at' => $t, 'updated_at' => $t,
                ]);

                foreach (DB::table('materias')->where('plan_estudio_id', $molde->plan_estudio_id)->orderBy('id')->get() as $materia) {
                    $grupo = DB::table('grupos')->where(['periodo_id' => $molde->periodo_ingreso_id, 'materia_id' => $materia->id, 'clave' => 'B'])->value('id')
                        ?? DB::table('grupos')->insertGetId([
                            'periodo_id' => $molde->periodo_ingreso_id, 'materia_id' => $materia->id, 'clave' => 'B', 'docente_id' => $docente->id,
                            'modalidad_id' => $molde->modalidad_id, 'sede_externa_id' => $molde->sede_externa_id, 'created_at' => $t, 'updated_at' => $t,
                        ]);
                    $acta = DB::table('actas')->where(['grupo_id' => $grupo, 'tipo' => 'ordinaria'])->value('id')
                        ?? DB::table('actas')->insertGetId(['grupo_id' => $grupo, 'tipo' => 'ordinaria', 'estado' => 'abierta', 'created_at' => $t, 'updated_at' => $t]);

                    $nota = ($i + $materia->id) % 7 + 4;            // 4 a 10, determinista
                    $inscripcion = DB::table('inscripciones_materia')->insertGetId([
                        'alumno_id' => $alumno, 'grupo_id' => $grupo, 'estado' => $nota >= 6 ? 'acreditada' : 'no_acreditada',
                        'calificacion_final' => $nota, 'created_at' => $t, 'updated_at' => $t,
                    ]);
                    DB::table('calificaciones')->insert([
                        'acta_id' => $acta, 'inscripcion_materia_id' => $inscripcion, 'calificacion' => $nota,
                        'capturada_por' => $docente->id, 'capturada_ip' => '127.0.0.1', 'created_at' => $t, 'updated_at' => $t,
                    ]);
                }

                $situacion->recalcular($alumno, registrarEnBitacora: false);   // carga inicial: no ensucia la bitácora

                if ($siguientePeriodo && $i % 4 === 0) {
                    DB::table('reinscripciones')->insert([
                        'alumno_id' => $alumno, 'periodo_id' => $siguientePeriodo, 'cuatrimestre' => 2,
                        'estado' => 'pendiente_documentos', 'created_at' => $t, 'updated_at' => $t,
                    ]);
                }
            });
        }

        // Alertas de ejemplo para el tablero (del PanelDemoSeeder del equipo).
        $demo2 = $base[1];
        foreach ([
            'reinscripcion_incompleta' => 'DEMO: verificar requisitos pendientes de reinscripción.',
            'regularizacion_por_vencer' => 'DEMO: revisar la fecha límite de regularización.',
        ] as $tipo => $mensaje) {
            DB::table('alertas')->insertOrIgnore([
                'tipo' => $tipo, 'severidad' => 'aviso', 'alumno_id' => $demo2->id, 'persona_id' => $demo2->persona_id,
                'periodo_id' => $demo2->periodo_ingreso_id, 'mensaje' => $mensaje, 'estado' => 'abierta',
                'clave_unica' => 'demo:'.$tipo.':'.$demo2->id, 'created_at' => $t, 'updated_at' => $t,
            ]);
        }
    }

    private function escalaProvisional(\DateTimeInterface $t): void
    {
        foreach (['escala_calificacion_maxima' => '10', 'calificacion_minima_aprobatoria' => '6'] as $clave => $valor) {
            DB::table('parametros_academicos')
                ->where('clave', $clave)->whereNull('plan_estudio_id')->whereNull('vigente_desde_periodo_id')
                ->whereNull('valor')
                ->update(['valor' => $valor, 'confirmado' => false, 'fuente' => 'DEMO local: provisional, no normativa UPM (P24)', 'updated_at' => $t]);
        }
    }
}
