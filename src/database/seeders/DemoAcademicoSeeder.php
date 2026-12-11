<?php

namespace Database\Seeders;

use App\Core\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

/**
 * Datos académicos FICTICIOS para desarrollo y pruebas: dos carreras demo (una con modalidad dual),
 * plan, materias con créditos, un periodo con fechas límite, una sede externa y dos alumnos
 * (DEMO0001 regular, DEMO0002 con una materia no acreditada). Ninguna persona real.
 */
class DemoAcademicoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoAcademicoSeeder no se ejecuta en producción.');
        }
        if (DB::table('alumnos')->where('matricula', 'DEMO0001')->exists()) {
            return;
        }

        $t = now();
        $mod = DB::table('modalidades')->pluck('id', 'clave');

        $isw = DB::table('carreras')->insertGetId(['clave' => 'DEMO-ISW', 'nombre' => 'Ingeniería en Software (demo)', 'nivel' => 'ingenieria', 'created_at' => $t, 'updated_at' => $t]);
        $lca = DB::table('carreras')->insertGetId(['clave' => 'DEMO-LCA', 'nombre' => 'Licenciatura en Comercio y Aduanas (demo, dual)', 'nivel' => 'licenciatura', 'created_at' => $t, 'updated_at' => $t]);
        DB::table('carrera_modalidad')->insert([
            ['carrera_id' => $isw, 'modalidad_id' => $mod['escolarizada']],
            ['carrera_id' => $isw, 'modalidad_id' => $mod['mixta']],
            ['carrera_id' => $lca, 'modalidad_id' => $mod['escolarizada']],
            ['carrera_id' => $lca, 'modalidad_id' => $mod['dual']],
        ]);

        $planIsw = DB::table('planes_estudio')->insertGetId(['carrera_id' => $isw, 'clave' => 'ISW-2024', 'nombre' => 'Plan demo 2024', 'vigente_desde' => '2024-09-01', 'total_cuatrimestres' => 10, 'total_creditos' => 375, 'created_at' => $t, 'updated_at' => $t]);
        $planLca = DB::table('planes_estudio')->insertGetId(['carrera_id' => $lca, 'clave' => 'LCA-2024', 'nombre' => 'Plan demo 2024', 'vigente_desde' => '2024-09-01', 'total_cuatrimestres' => 10, 'total_creditos' => 360, 'created_at' => $t, 'updated_at' => $t]);

        $materias = [];
        foreach ([
            [$planIsw, 'ISW-101', 'Fundamentos de programación (demo)', 1, 7.5, false],
            [$planIsw, 'ISW-102', 'Matemáticas discretas (demo)', 1, 6, false],
            [$planIsw, 'ISW-103', 'Inglés I (demo)', 1, 4.5, false],
            [$planLca, 'LCA-101', 'Introducción al comercio exterior (demo)', 1, 6, false],
            [$planLca, 'LCA-102', 'Práctica aduanal I (demo, en sitio)', 1, 7.5, true],
        ] as [$plan, $clave, $nombre, $cuatri, $creditos, $sitio]) {
            $materias[$clave] = DB::table('materias')->insertGetId(['plan_estudio_id' => $plan, 'clave' => $clave, 'nombre' => $nombre, 'cuatrimestre' => $cuatri, 'creditos' => $creditos, 'horas_teoria' => 3, 'horas_practica' => 2, 'en_sitio' => $sitio, 'created_at' => $t, 'updated_at' => $t]);
        }

        $periodo = DB::table('periodos')->insertGetId([
            'clave' => 'DEMO-2026-3', 'nombre' => 'Septiembre–Diciembre 2026 (demo)', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2026-12-15',
            'inicio_registro' => '2026-08-01', 'fin_registro' => '2026-08-31', 'inicio_reinscripcion' => '2026-08-15', 'fin_reinscripcion' => '2026-08-31',
            'inicio_captura' => '2026-12-01', 'fin_captura' => '2026-12-10', 'limite_regularizacion' => '2026-12-12',
            'inicio_extraordinario' => '2027-01-07', 'fin_extraordinario' => '2027-01-14', 'estado' => 'en_curso', 'created_at' => $t, 'updated_at' => $t,
        ]);

        $sede = DB::table('sedes_externas')->insertGetId(['nombre' => 'Agencia aduanal demo', 'responsable_nombre' => 'Responsable demo', 'convenio_folio' => 'CONV-DEMO-01', 'convenio_vigente_hasta' => '2027-12-31', 'created_at' => $t, 'updated_at' => $t]);

        $docente = User::query()->firstOrCreate(['email' => 'docente@demo.test'], ['name' => 'Docente demo', 'password' => 'password']);

        $alumnos = [
            ['DEMO0001', 'Alumna Demo', 'Uno', 'XEXX010101MDFXXX01', 'M', $isw, $planIsw, $mod['escolarizada'], null, ['ISW-101' => 9, 'ISW-102' => 8.5, 'ISW-103' => 9.5], 'regular', 0],
            ['DEMO0002', 'Alumno Demo', 'Dos', 'XEXX010101HDFXXX02', 'H', $lca, $planLca, $mod['dual'], $sede, ['LCA-101' => 0, 'LCA-102' => 8], 'irregular', 0],
        ];

        foreach ($alumnos as [$matricula, $nombres, $apellido, $curp, $sexo, $carrera, $plan, $modalidad, $sedeAlumno, $califs, $situacion, $reprobadas]) {
            $persona = DB::table('personas')->insertGetId(['uuid' => (string) Str::uuid(), 'curp' => $curp, 'nombres' => $nombres, 'primer_apellido' => $apellido, 'fecha_nacimiento' => '2007-01-01', 'sexo' => $sexo, 'nacionalidad' => 'Mexicana', 'created_at' => $t, 'updated_at' => $t]);
            $creditos = 0;
            $alumno = DB::table('alumnos')->insertGetId(['persona_id' => $persona, 'matricula' => $matricula, 'carrera_id' => $carrera, 'plan_estudio_id' => $plan, 'modalidad_id' => $modalidad, 'sede_externa_id' => $sedeAlumno, 'periodo_ingreso_id' => $periodo, 'situacion_academica' => $situacion, 'reprobadas_acumuladas' => $reprobadas, 'created_at' => $t, 'updated_at' => $t]);

            foreach ($califs as $claveMateria => $calificacion) {
                $grupo = DB::table('grupos')->where(['periodo_id' => $periodo, 'materia_id' => $materias[$claveMateria], 'clave' => 'A'])->value('id')
                    ?? DB::table('grupos')->insertGetId(['periodo_id' => $periodo, 'materia_id' => $materias[$claveMateria], 'clave' => 'A', 'docente_id' => $docente->id, 'modalidad_id' => $modalidad, 'sede_externa_id' => $sedeAlumno, 'created_at' => $t, 'updated_at' => $t]);
                $acta = DB::table('actas')->where(['grupo_id' => $grupo, 'tipo' => 'ordinaria'])->value('id')
                    ?? DB::table('actas')->insertGetId(['grupo_id' => $grupo, 'tipo' => 'ordinaria', 'estado' => 'cerrada', 'cerrada_por' => $docente->id, 'cerrada_at' => $t, 'created_at' => $t, 'updated_at' => $t]);
                // Demo: se toma 6 como mínima aprobatoria SOLO para estos datos ficticios (la oficial es P24).
                $acredito = $calificacion >= 7; // escala oficial: 0 o de 7 a 10
                $inscripcion = DB::table('inscripciones_materia')->insertGetId(['alumno_id' => $alumno, 'grupo_id' => $grupo, 'estado' => $acredito ? 'acreditada' : 'no_acreditada', 'calificacion_final' => $calificacion, 'created_at' => $t, 'updated_at' => $t]);
                DB::table('calificaciones')->insert(['acta_id' => $acta, 'inscripcion_materia_id' => $inscripcion, 'calificacion' => $calificacion, 'capturada_por' => $docente->id, 'capturada_ip' => '127.0.0.1', 'created_at' => $t, 'updated_at' => $t]);
                if ($acredito) {
                    $creditos += (float) DB::table('materias')->where('id', $materias[$claveMateria])->value('creditos');
                }
            }
            DB::table('alumnos')->where('id', $alumno)->update(['creditos_acumulados' => $creditos]);
        }

        // Convocatoria de ingreso abierta (demo) para probar la solicitud de ingreso del portal del alumno.
        $hoy = now(config('escolares.zona_horaria'))->startOfDay();
        $periodoIngreso = DB::table('periodos')->insertGetId([
            'clave' => 'DEMO-2027-1', 'nombre' => 'Enero–Abril 2027 (demo)', 'fecha_inicio' => '2027-01-11', 'fecha_fin' => '2027-04-30',
            'inicio_registro' => $hoy->copy()->subDays(15)->toDateString(), 'fin_registro' => $hoy->copy()->addDays(45)->toDateString(),
            'estado' => 'planeado', 'created_at' => $t, 'updated_at' => $t,
        ]);
        $convocatoria = DB::table('convocatorias')->insertGetId([
            'periodo_id' => $periodoIngreso, 'nombre' => 'Convocatoria de ingreso enero 2027 (demo)',
            'fecha_inicio' => $hoy->copy()->subDays(15)->toDateString(), 'fecha_fin' => $hoy->copy()->addDays(45)->toDateString(),
            'activa' => true, 'created_at' => $t, 'updated_at' => $t,
        ]);
        foreach (['ACTA_NACIMIENTO', 'CURP', 'CERT_BACHILLERATO', 'COMPROBANTE_DOMICILIO', 'FOTOGRAFIA'] as $claveDoc) {
            DB::table('convocatoria_documentos')->insert([
                'convocatoria_id' => $convocatoria,
                'tipo_documento_id' => DB::table('tipos_documento')->where('clave', $claveDoc)->value('id'),
                'obligatorio' => true, 'aplica_a' => 'todos',
            ]);
        }

        // Aspirante demo sin datos todavía: para llenar la solicitud de ingreso desde cero.
        $aspirante = User::query()->firstOrCreate(['email' => 'aspirante@demo.test'], ['name' => 'Aspirante demo', 'password' => 'password']);
        if (Role::query()->where('name', Rol::Alumno->value)->exists()) {
            $aspirante->syncRoles([Rol::Alumno->value]);
        }

        // Vincula la cuenta demo de alumno con su persona, si existe.
        $personaUno = DB::table('alumnos')->where('matricula', 'DEMO0001')->value('persona_id');
        User::query()->where('email', 'alumno@demo.test')->whereNull('persona_id')->update(['persona_id' => $personaUno]);
    }
}
