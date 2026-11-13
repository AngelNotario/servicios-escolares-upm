<?php

namespace Tests\Feature\Core;

use App\Core\Services\FolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FolioServiceTest extends TestCase
{
    use RefreshDatabase;

    private FolioService $folios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folios = app(FolioService::class);
    }

    public function test_genera_folios_consecutivos_con_formato_se_anio_xxxx(): void
    {
        $fecha = Carbon::create(2026, 10, 9, 12, 0, 0, 'America/Mexico_City');

        $this->assertSame('SE-2026-0001', $this->folios->siguiente($fecha));
        $this->assertSame('SE-2026-0002', $this->folios->siguiente($fecha));
        $this->assertSame('SE-2026-0003', $this->folios->siguiente($fecha));
    }

    public function test_el_consecutivo_reinicia_cada_anio(): void
    {
        $this->folios->siguiente(Carbon::create(2026, 6, 1, 12, 0, 0, 'America/Mexico_City'));
        $this->folios->siguiente(Carbon::create(2026, 6, 1, 12, 0, 0, 'America/Mexico_City'));

        $this->assertSame('SE-2027-0001', $this->folios->siguiente(Carbon::create(2027, 1, 2, 12, 0, 0, 'America/Mexico_City')));
    }

    public function test_el_anio_se_toma_en_hora_de_mexico_no_en_utc(): void
    {
        // 1 de enero 2027 a las 03:00 UTC = 31 de diciembre 2026 a las 21:00 en Ciudad de México.
        $fecha = Carbon::create(2027, 1, 1, 3, 0, 0, 'UTC');

        $this->assertSame('SE-2026-0001', $this->folios->siguiente($fecha));
    }

    public function test_cien_folios_seguidos_no_se_repiten(): void
    {
        $fecha = Carbon::create(2026, 3, 1, 12, 0, 0, 'America/Mexico_City');
        $generados = [];
        for ($i = 0; $i < 100; $i++) {
            $generados[] = $this->folios->siguiente($fecha);
        }

        $this->assertCount(100, array_unique($generados));
        $this->assertSame('SE-2026-0100', end($generados));
    }

    public function test_formato_crece_a_cinco_digitos_despues_de_9999(): void
    {
        $this->assertSame('SE-2026-9999', $this->folios->formatear(2026, 9999));
        $this->assertSame('SE-2026-10000', $this->folios->formatear(2026, 10000));
    }

    public function test_valida_formato(): void
    {
        $this->assertTrue($this->folios->esValido('SE-2026-0001'));
        $this->assertTrue($this->folios->esValido('SE-2026-10000'));
        $this->assertFalse($this->folios->esValido('SE-26-0001'));
        $this->assertFalse($this->folios->esValido('XX-2026-0001'));
        $this->assertFalse($this->folios->esValido('SE-2026-001'));
    }
}
