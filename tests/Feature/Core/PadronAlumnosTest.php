<?php

namespace Tests\Feature\Core;

use App\Core\Contracts\PadronAlumnosContract;
use App\Core\Enums\EstatusAcademico;
use App\Core\Padron\FakePadronAlumnos;
use Tests\TestCase;

class PadronAlumnosTest extends TestCase
{
    public function test_en_pruebas_se_usa_el_padron_ficticio(): void
    {
        $this->assertInstanceOf(FakePadronAlumnos::class, app(PadronAlumnosContract::class));
    }

    public function test_el_padron_ficticio_responde_por_matricula(): void
    {
        $padron = app(PadronAlumnosContract::class);

        $this->assertSame('DEMO0001', $padron->alumnoPorMatricula('DEMO0001')?->matricula);
        $this->assertNull($padron->alumnoPorMatricula('NO-EXISTE'));
        $this->assertSame(EstatusAcademico::SinDatos, $padron->estatusAcademico('NO-EXISTE', '2026-3'));
    }

    public function test_la_conexion_padron_esta_registrada(): void
    {
        $this->assertSame('pgsql', config('database.connections.padron.driver'));
    }
}
