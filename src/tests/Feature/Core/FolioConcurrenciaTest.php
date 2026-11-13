<?php

namespace Tests\Feature\Core;

use App\Core\Services\FolioService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Demuestra que mientras una transacción tiene «tomado» el consecutivo del año, otra conexión
 * no puede obtener número (espera el bloqueo). Por eso nunca hay folios duplicados.
 *
 * Usa DatabaseMigrations (no RefreshDatabase) porque necesita dos conexiones reales sin una
 * transacción envolvente.
 */
class FolioConcurrenciaTest extends TestCase
{
    use DatabaseMigrations;

    public function test_una_segunda_conexion_espera_el_bloqueo_del_consecutivo(): void
    {
        config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
        $b = DB::connection('pgsql_b');
        $folios = app(FolioService::class);

        // La fila del año ya existe y está confirmada (caso normal después del primer trámite del año).
        $folios->siguiente();

        DB::beginTransaction();
        $enCurso = $folios->siguiente();   // conexión A toma la fila del año y la mantiene bloqueada
        $anio = (int) substr($enCurso, 3, 4);
        $numeroA = (int) substr($enCurso, 8);

        $b->statement("SET lock_timeout = '500ms'");

        try {
            $b->select('UPDATE folio_consecutivos SET ultimo = ultimo + 1 WHERE anio = ? RETURNING ultimo', [$anio]);
            $this->fail('La segunda conexión no debió obtener el consecutivo mientras A lo tiene bloqueado.');
        } catch (QueryException $e) {
            // 55P03 = lock_not_available (independiente del idioma del servidor)
            $this->assertSame('55P03', (string) $e->getCode());
        } finally {
            DB::commit();
        }

        // Liberado el bloqueo, B obtiene el siguiente número sin repetir.
        $b->statement("SET lock_timeout = '5s'");
        $fila = $b->selectOne('UPDATE folio_consecutivos SET ultimo = ultimo + 1 WHERE anio = ? RETURNING ultimo', [$anio]);
        $this->assertSame($numeroA + 1, (int) $fila->ultimo);

        $b->disconnect();
    }
}
