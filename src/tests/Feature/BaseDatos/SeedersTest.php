<?php

namespace Tests\Feature\BaseDatos;

use Database\Seeders\CatalogosBaseSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoAcademicoSeeder;
use Database\Seeders\DemoExposicionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function test_datos_de_demostracion_completos_e_idempotentes(): void
    {
        $this->app['env'] = 'local';
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // segunda vez no duplica

        $this->assertSame(100, DB::table('alumnos')->count());
        $this->assertSame(50, DB::table('tramites')->count());
        $this->assertSame(150, DB::table('documentos')->count());
        $this->assertSame(50, DB::table('users')->where('email', 'like', 'exposicion%@demo.test')->count());
        // Trámites demo con folio real e historial coherente con su estado.
        $this->assertSame(0, DB::table('tramites')->where('folio', 'not like', 'SE-%')->count());
        $sinHistorial = DB::table('tramites as t')->whereNotExists(fn ($q) => $q->from('tramite_historial as h')->whereColumn('h.tramite_id', 't.id')->whereColumn('h.estado_nuevo', 't.estado'))->count();
        $this->assertSame(0, $sinHistorial);
        // Escala oficial (normas 25ª; Servicios Escolares 11/12/2026): 0 o de 7 a 10.
        $escala = DB::table('parametros_academicos')->where('clave', 'calificacion_minima_aprobatoria')->first();
        $this->assertSame('7', $escala->valor);
        $this->assertTrue((bool) $escala->confirmado);
        // Los archivos demo existen en el disco privado y son PDF.
        $ruta = DB::table('documentos')->value('ruta');
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('local')->get($ruta));
    }

    public function test_los_seeders_de_demostracion_no_corren_fuera_de_local(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->seed(DemoExposicionSeeder::class);
    }
}
