<?php

namespace Tests\Feature\BaseDatos;

use Database\Seeders\CatalogosBaseSeeder;
use Database\Seeders\DemoAcademicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogos_base_son_idempotentes(): void
    {
        $this->seed(CatalogosBaseSeeder::class);
        $this->seed(CatalogosBaseSeeder::class);

        $this->assertSame(['dual', 'escolarizada', 'mixta'], DB::table('modalidades')->orderBy('clave')->pluck('clave')->all());
        $this->assertSame(1, DB::table('parametros_academicos')->where('clave', 'max_reprobadas_acumuladas')->count());
        $this->assertGreaterThanOrEqual(20, DB::table('metricas_definiciones')->count());
    }

    public function test_lo_no_definido_por_el_area_queda_sin_valor_y_sin_confirmar(): void
    {
        $this->seed(CatalogosBaseSeeder::class);

        $recuperacion = DB::table('parametros_academicos')->where('clave', 'dias_max_inicio_recuperacion')->first();
        $this->assertNull($recuperacion->valor);
        $this->assertFalse((bool) $recuperacion->confirmado);

        $umbral = DB::table('parametros_academicos')->where('clave', 'max_reprobadas_acumuladas')->first();
        $this->assertSame('4', $umbral->valor);
        $this->assertTrue((bool) $umbral->confirmado);
    }

    public function test_datos_demo_completos_y_coherentes(): void
    {
        $this->seed([CatalogosBaseSeeder::class, DemoAcademicoSeeder::class]);
        $this->seed(DemoAcademicoSeeder::class); // segunda vez no duplica

        $this->assertSame(2, DB::table('alumnos')->count());
        $dual = DB::table('alumnos as a')->join('modalidades as m', 'm.id', '=', 'a.modalidad_id')->where('a.matricula', 'DEMO0002')->first(['m.clave', 'a.sede_externa_id']);
        $this->assertSame('dual', $dual->clave);
        $this->assertNotNull($dual->sede_externa_id);
        $this->assertEquals(18.0, (float) DB::table('alumnos')->where('matricula', 'DEMO0001')->value('creditos_acumulados'));
    }
}
