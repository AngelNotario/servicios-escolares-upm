<?php

namespace Tests\Feature\Seguridad;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Bitácoras particionadas por mes (doc 14, ADR-006).
 */
class BitacorasParticionesTest extends TestCase
{
    use RefreshDatabase;

    private function particionDe(string $tabla, int $id): string
    {
        return DB::selectOne("SELECT tableoid::regclass::text AS p FROM {$tabla} WHERE id = ?", [$id])->p;
    }

    public function test_un_registro_de_hoy_cae_en_la_particion_del_mes(): void
    {
        $id = DB::table('bitacora_autenticacion')->insertGetId(['correo' => 'x@demo.test', 'evento' => 'login_fallido', 'ip' => '10.0.0.5']);

        $this->assertSame('bitacora_autenticacion_'.now()->format('Y_m'), $this->particionDe('bitacora_autenticacion', $id));
    }

    public function test_un_registro_sin_particion_mensual_cae_en_la_default(): void
    {
        $id = DB::table('bitacora_accesos')->insertGetId(['accion' => 'ver_expediente', 'created_at' => '2020-01-15 10:00:00+00']);

        $this->assertSame('bitacora_accesos_default', $this->particionDe('bitacora_accesos', $id));
    }

    public function test_el_comando_crea_particiones_por_adelantado(): void
    {
        $this->artisan('bitacoras:particiones', ['--meses' => 4])->assertSuccessful();

        $esperada = 'bitacora_cambios_'.now()->startOfMonth()->addMonths(3)->format('Y_m');
        $this->assertNotNull(DB::selectOne('SELECT to_regclass(?) AS r', [$esperada])->r);
    }

    public function test_sin_retencion_definida_no_se_borra_nada(): void
    {
        $this->artisan('bitacoras:purgar')->expectsOutputToContain('Retención no definida')->assertSuccessful();
    }

    public function test_evento_invalido_rechazado_por_la_base(): void
    {
        try {
            DB::table('bitacora_autenticacion')->insert(['evento' => 'inventado']);
            $this->fail('Debió rechazarse.');
        } catch (QueryException $e) {
            $this->assertSame('23514', (string) $e->getCode());
        }
    }
}
