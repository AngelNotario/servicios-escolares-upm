<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * S2-06: comprueba que la cuenta del padrón conecta y que es de SOLO LECTURA.
 * El intento de escritura se hace dentro de una transacción que siempre se revierte.
 */
class ProbarConexionPadron extends Command
{
    protected $signature = 'padron:probar';

    protected $description = 'Prueba la conexión de solo lectura al padrón de alumnos (S2-06)';

    public function handle(): int
    {
        try {
            $db = DB::connection('padron');
            $db->select('select 1');
        } catch (Throwable $e) {
            $this->error('No se pudo conectar al padrón: '.$e->getMessage());
            $this->line('Revisa la VPN y las variables PADRON_DB_* del .env');

            return self::FAILURE;
        }

        $this->info('Conexión al padrón: OK');

        try {
            $db->transaction(function () use ($db): void {
                $db->statement('create table _prueba_escritura_se (id int)');

                throw new RuntimeException('se_pudo_escribir');
            });
        } catch (QueryException) {
            $this->info('La cuenta no puede crear tablas: solo lectura confirmada.');

            return self::SUCCESS;
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'se_pudo_escribir') {
                $this->error('La cuenta PUEDE crear tablas (se revirtió): no es de solo lectura. Avisar a DII.');

                return self::FAILURE;
            }

            throw $e;
        }
    }
}
