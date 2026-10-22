<?php

namespace Tests\Feature\BaseDatos;

use Database\Seeders\CatalogosBaseSeeder;
use Database\Seeders\DemoAcademicoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Esquema único del sistema (ADR-005, 22/10/2026): existencia de tablas y restricciones que
 * protegen la integridad en la propia base. Se compara SQLSTATE (23514 = CHECK, 23505 = UNIQUE).
 */
class EsquemaTest extends TestCase
{
    use RefreshDatabase;

    private const TABLAS = [
        // Núcleo
        'users', 'personas', 'tipos_tramite', 'tramites', 'tramite_historial', 'folio_consecutivos',
        // Académico
        'modalidades', 'carreras', 'carrera_modalidad', 'planes_estudio', 'materias', 'sedes_externas', 'periodos', 'parametros_academicos',
        // Ingreso y alumnos
        'tipos_documento', 'convocatorias', 'convocatoria_documentos', 'preregistros', 'cambios_carrera', 'alumnos', 'registros', 'reinscripciones',
        // Documentos
        'documentos', 'verificaciones_documento', 'certificados_bachillerato', 'documentos_emitidos',
        // Calificaciones y regularidad
        'grupos', 'inscripciones_materia', 'actas', 'calificaciones', 'correcciones_calificacion',
        'situacion_academica_historial', 'casos_academicos', 'recuperaciones',
        // Alertas, formatos y métricas
        'alertas', 'formatos', 'formato_generaciones', 'metricas_definiciones', 'metricas_valores',
        // Seguridad
        'bitacora_autenticacion', 'bitacora_accesos', 'bitacora_cambios',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CatalogosBaseSeeder::class, DemoAcademicoSeeder::class]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function tablas(): array
    {
        return array_combine(self::TABLAS, array_map(fn ($t) => [$t], self::TABLAS));
    }

    #[DataProvider('tablas')]
    public function test_existe_la_tabla(string $tabla): void
    {
        $this->assertTrue(Schema::hasTable($tabla), "Falta la tabla {$tabla}");
    }

    private function esperarViolacion(string $sqlstate, callable $accion): void
    {
        try {
            $accion();
            $this->fail("Se esperaba la violación {$sqlstate}.");
        } catch (QueryException $e) {
            $this->assertSame($sqlstate, (string) $e->getCode(), $e->getMessage());
        }
    }

    private function id(string $tabla, array $donde): int
    {
        return (int) DB::table($tabla)->where($donde)->value('id');
    }

    public function test_periodo_con_fin_antes_del_inicio(): void
    {
        $this->esperarViolacion('23514', fn () => DB::table('periodos')->insert([
            'clave' => 'X', 'nombre' => 'X', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-01-01',
        ]));
    }

    public function test_materia_sin_creditos(): void
    {
        $plan = $this->id('planes_estudio', ['clave' => 'ISW-2024']);
        $this->esperarViolacion('23514', fn () => DB::table('materias')->insert([
            'plan_estudio_id' => $plan, 'clave' => 'X-1', 'nombre' => 'X', 'cuatrimestre' => 1, 'creditos' => 0,
        ]));
    }

    public function test_matricula_duplicada(): void
    {
        $alumno = (array) DB::table('alumnos')->where('matricula', 'DEMO0001')->first();
        $persona = DB::table('personas')->insertGetId(['uuid' => fake()->uuid(), 'nombres' => 'Otra', 'primer_apellido' => 'Persona']);
        unset($alumno['id']);
        $alumno['persona_id'] = $persona;
        $this->esperarViolacion('23505', fn () => DB::table('alumnos')->insert($alumno));
    }

    public function test_curp_con_formato_invalido(): void
    {
        $this->esperarViolacion('23514', fn () => DB::table('personas')->insert([
            'uuid' => fake()->uuid(), 'curp' => 'NOESUNACURP', 'nombres' => 'X', 'primer_apellido' => 'Y',
        ]));
    }

    public function test_calificacion_fuera_de_rango(): void
    {
        $id = (int) DB::table('calificaciones')->value('id');
        $this->esperarViolacion('23514', fn () => DB::table('calificaciones')->where('id', $id)->update(['calificacion' => 101]));
    }

    public function test_acta_cerrada_sin_responsable(): void
    {
        $id = (int) DB::table('actas')->value('id');
        $this->esperarViolacion('23514', fn () => DB::table('actas')->where('id', $id)->update(['cerrada_por' => null]));
    }

    public function test_registro_completo_exige_alumno_y_certificado_verificado(): void
    {
        $persona = DB::table('personas')->insertGetId(['uuid' => fake()->uuid(), 'nombres' => 'Aspirante', 'primer_apellido' => 'Demo']);
        $periodo = $this->id('periodos', ['clave' => 'DEMO-2026-3']);
        $conv = DB::table('convocatorias')->insertGetId(['periodo_id' => $periodo, 'nombre' => 'Conv', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-07-01']);
        $pre = DB::table('preregistros')->insertGetId([
            'uuid' => fake()->uuid(), 'folio' => 'PRE-1', 'persona_id' => $persona, 'convocatoria_id' => $conv,
            'carrera_id' => $this->id('carreras', ['clave' => 'DEMO-ISW']), 'modalidad_id' => $this->id('modalidades', ['clave' => 'escolarizada']),
        ]);

        // Candado del certificado activo (punto 3): no puede quedar «completo».
        $this->esperarViolacion('23514', fn () => DB::table('registros')->insert([
            'uuid' => fake()->uuid(), 'preregistro_id' => $pre, 'periodo_id' => $periodo, 'estado' => 'completo',
        ]));
    }

    public function test_cambio_de_carrera_a_la_misma_carrera(): void
    {
        $persona = DB::table('personas')->insertGetId(['uuid' => fake()->uuid(), 'nombres' => 'A', 'primer_apellido' => 'B']);
        $periodo = $this->id('periodos', ['clave' => 'DEMO-2026-3']);
        $carrera = $this->id('carreras', ['clave' => 'DEMO-ISW']);
        $conv = DB::table('convocatorias')->insertGetId(['periodo_id' => $periodo, 'nombre' => 'Conv', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-07-01']);
        $pre = DB::table('preregistros')->insertGetId([
            'uuid' => fake()->uuid(), 'folio' => 'PRE-2', 'persona_id' => $persona, 'convocatoria_id' => $conv,
            'carrera_id' => $carrera, 'modalidad_id' => $this->id('modalidades', ['clave' => 'escolarizada']),
        ]);

        $this->esperarViolacion('23514', fn () => DB::table('cambios_carrera')->insert([
            'preregistro_id' => $pre, 'carrera_origen_id' => $carrera, 'carrera_destino_id' => $carrera,
        ]));
    }

    public function test_un_solo_caso_abierto_por_tipo_alumno_y_periodo(): void
    {
        $fila = [
            'alumno_id' => $this->id('alumnos', ['matricula' => 'DEMO0002']),
            'periodo_id' => $this->id('periodos', ['clave' => 'DEMO-2026-3']),
            'tipo' => 'reprobacion_acumulada', 'origen' => 'automatico',
        ];
        DB::table('casos_academicos')->insert($fila);

        $this->esperarViolacion('23505', fn () => DB::table('casos_academicos')->insert($fila));
    }

    public function test_caso_manual_exige_quien_lo_abre(): void
    {
        $this->esperarViolacion('23514', fn () => DB::table('casos_academicos')->insert([
            'alumno_id' => $this->id('alumnos', ['matricula' => 'DEMO0002']),
            'periodo_id' => $this->id('periodos', ['clave' => 'DEMO-2026-3']),
            'tipo' => 'otro', 'origen' => 'manual',
        ]));
    }

    public function test_alertas_no_se_duplican_al_reejecutar_la_tarea(): void
    {
        $alerta = ['tipo' => 'reinscripcion_incompleta', 'mensaje' => 'Demo', 'clave_unica' => 'reinscripcion_incompleta:1:DEMO-2026-3'];
        DB::table('alertas')->insert($alerta);

        $this->esperarViolacion('23505', fn () => DB::table('alertas')->insert($alerta));
    }

    public function test_parametro_global_duplicado(): void
    {
        $this->esperarViolacion('23505', fn () => DB::table('parametros_academicos')->insert([
            'clave' => 'max_reprobadas_acumuladas', 'tipo' => 'entero', 'valor' => '5', 'descripcion' => 'duplicado',
        ]));
    }

    public function test_solo_una_version_vigente_por_formato_y_ciclo(): void
    {
        $base = ['clave' => 'F911', 'nombre' => 'Formato 911', 'ciclo' => '2026-2027', 'definicion' => '{}', 'vigente' => true];
        DB::table('formatos')->insert($base + ['version' => 1]);

        $this->esperarViolacion('23505', fn () => DB::table('formatos')->insert($base + ['version' => 2]));
    }
}
