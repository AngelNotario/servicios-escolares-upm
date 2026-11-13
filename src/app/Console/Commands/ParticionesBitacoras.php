<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Crea por adelantado las particiones mensuales de las bitácoras (doc 14).
 * En producción corre con el usuario dueño del esquema (pgsql_migraciones), porque la app no tiene DDL.
 */
class ParticionesBitacoras extends Command
{
    protected $signature = 'bitacoras:particiones {--meses=3 : Meses hacia adelante, incluido el actual}';

    protected $description = 'Crea las particiones mensuales de las bitácoras de seguridad';

    public const TABLAS = ['bitacora_autenticacion', 'bitacora_accesos', 'bitacora_cambios'];

    public function handle(): int
    {
        $db = DB::connection(config('database.connections.pgsql_migraciones') ? 'pgsql_migraciones' : null);
        $meses = max(1, (int) $this->option('meses'));

        foreach (self::TABLAS as $tabla) {
            for ($i = 0; $i < $meses; $i++) {
                $nombre = $db->selectOne("SELECT crear_particion_mensual(?, (date_trunc('month', CURRENT_DATE) + make_interval(months => ?::int))::date) AS n", [$tabla, $i])->n;
                $this->line("  {$nombre}");
            }
        }

        $this->info('Particiones listas.');

        return self::SUCCESS;
    }
}
