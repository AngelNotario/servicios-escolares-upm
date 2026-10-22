<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Suelta las particiones mensuales más antiguas que la retención (doc 14, ADR-006).
 * Antes de purgar, el respaldo mensual debe contener esos meses. Sin retención definida (P35) no hace nada.
 */
class PurgarBitacoras extends Command
{
    protected $signature = 'bitacoras:purgar {--meses= : Meses a conservar (por defecto, parámetro meses_retencion_bitacoras)} {--simular : Solo muestra qué borraría}';

    protected $description = 'Elimina particiones de bitácoras más antiguas que la retención';

    public function handle(): int
    {
        $meses = $this->option('meses') ?? DB::table('parametros_academicos')
            ->where('clave', 'meses_retencion_bitacoras')->whereNull('plan_estudio_id')->value('valor');

        if ($meses === null || (int) $meses < 1) {
            $this->warn('Retención no definida (P35): no se borra nada.');

            return self::SUCCESS;
        }

        $limite = now()->startOfMonth()->subMonths((int) $meses)->format('Y_m');
        $db = DB::connection(config('database.connections.pgsql_migraciones') ? 'pgsql_migraciones' : null);

        foreach (ParticionesBitacoras::TABLAS as $tabla) {
            $particiones = $db->select(
                "SELECT c.relname AS nombre FROM pg_inherits i JOIN pg_class c ON c.oid = i.inhrelid JOIN pg_class p ON p.oid = i.inhparent WHERE p.relname = ? AND c.relname ~ '_[0-9]{4}_[0-9]{2}$'",
                [$tabla],
            );
            foreach ($particiones as $p) {
                if (substr($p->nombre, -7) < $limite) {
                    $this->line(($this->option('simular') ? '[simulado] ' : '').'DROP '.$p->nombre);
                    if (! $this->option('simular')) {
                        $db->statement('DROP TABLE '.$db->getQueryGrammar()->wrapTable($p->nombre));
                    }
                }
            }
        }

        return self::SUCCESS;
    }
}
