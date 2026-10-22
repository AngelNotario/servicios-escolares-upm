<?php

namespace Tests\Feature\Core;

use App\Core\Enums\EstatusAcademico;
use App\Core\Padron\PadronAlumnosBaseDatos;
use Database\Seeders\CatalogosBaseSeeder;
use Database\Seeders\DemoAcademicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Contrato del alumno contra la base única (ADR-005).
 */
class PadronAlumnosBaseDatosTest extends TestCase
{
    use RefreshDatabase;

    private PadronAlumnosBaseDatos $padron;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CatalogosBaseSeeder::class, DemoAcademicoSeeder::class]);
        $this->padron = new PadronAlumnosBaseDatos(DB::connection());
    }

    public function test_alumno_por_matricula(): void
    {
        $alumno = $this->padron->alumnoPorMatricula('DEMO0001');

        $this->assertNotNull($alumno);
        $this->assertSame('Ingeniería en Software (demo)', $alumno->carrera);
        $this->assertSame('XEXX010101MDFXXX01', $alumno->curp);
        $this->assertNull($this->padron->alumnoPorMatricula('NO-EXISTE'));
    }

    public function test_calificaciones_del_periodo(): void
    {
        $calificaciones = $this->padron->calificaciones('DEMO0002', 'DEMO-2026-3');

        $this->assertCount(2, $calificaciones);
        $this->assertSame('LCA-101', $calificaciones[0]->claveMateria);
        $this->assertFalse($calificaciones[0]->acreditada);
        $this->assertTrue($calificaciones[1]->acreditada);
    }

    /**
     * Documenta el SUPUESTO provisional de P10 (no es regla confirmada).
     */
    public function test_estatus_supuesto_provisional_p10(): void
    {
        $this->assertSame(EstatusAcademico::Promovido, $this->padron->estatusAcademico('DEMO0001', 'DEMO-2026-3'));
        $this->assertSame(EstatusAcademico::Promovido, $this->padron->estatusAcademico('DEMO0002', 'DEMO-2026-3')); // irregular

        DB::table('alumnos')->where('matricula', 'DEMO0002')->update(['situacion_academica' => 'reprobacion_acumulada']);
        $this->assertSame(EstatusAcademico::NoPromovido, $this->padron->estatusAcademico('DEMO0002', 'DEMO-2026-3'));
        $this->assertSame(EstatusAcademico::SinDatos, $this->padron->estatusAcademico('NO-EXISTE', 'DEMO-2026-3'));
    }
}
