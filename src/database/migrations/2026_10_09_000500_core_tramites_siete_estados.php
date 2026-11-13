<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * S1-03 (acta de reunión): de 5 a 7 estados.
 * - Agrega «espera_informacion» y «cancelado».
 * - Renombra «listo» → «listo_para_entrega» (datos existentes incluidos, también en el historial).
 * - Agrega CHECK a los estados del historial.
 *
 * Los valores van escritos aquí (no se leen del enum) para que la migración no cambie de
 * significado si el enum cambia en el futuro.
 */
return new class extends Migration
{
    private const ESTADOS = ['recibido', 'en_revision', 'espera_informacion', 'listo_para_entrega', 'entregado', 'rechazado', 'cancelado'];

    private const ESTADOS_ANTERIORES = ['recibido', 'en_revision', 'listo', 'entregado', 'rechazado'];

    public function up(): void
    {
        DB::statement('ALTER TABLE tramites DROP CONSTRAINT IF EXISTS tramites_estado_check');

        DB::table('tramites')->where('estado', 'listo')->update(['estado' => 'listo_para_entrega']);
        DB::table('tramite_historial')->where('estado_nuevo', 'listo')->update(['estado_nuevo' => 'listo_para_entrega']);
        DB::table('tramite_historial')->where('estado_anterior', 'listo')->update(['estado_anterior' => 'listo_para_entrega']);

        $this->restringir(self::ESTADOS);
    }

    public function down(): void
    {
        $nuevos = ['espera_informacion', 'cancelado'];
        $enUso = DB::table('tramites')->whereIn('estado', $nuevos)->exists()
            || DB::table('tramite_historial')->whereIn('estado_nuevo', $nuevos)->exists();

        if ($enUso) {
            throw new RuntimeException('Hay trámites en «espera_informacion» o «cancelado»: no se puede volver a 5 estados sin perder información.');
        }

        $this->quitarRestricciones();

        DB::table('tramites')->where('estado', 'listo_para_entrega')->update(['estado' => 'listo']);
        DB::table('tramite_historial')->where('estado_nuevo', 'listo_para_entrega')->update(['estado_nuevo' => 'listo']);
        DB::table('tramite_historial')->where('estado_anterior', 'listo_para_entrega')->update(['estado_anterior' => 'listo']);

        $lista = $this->lista(self::ESTADOS_ANTERIORES);
        DB::statement("ALTER TABLE tramites ADD CONSTRAINT tramites_estado_check CHECK (estado IN ({$lista}))");
    }

    /**
     * @param  list<string>  $estados
     */
    private function restringir(array $estados): void
    {
        $lista = $this->lista($estados);

        DB::statement("ALTER TABLE tramites ADD CONSTRAINT tramites_estado_check CHECK (estado IN ({$lista}))");
        DB::statement("ALTER TABLE tramite_historial ADD CONSTRAINT tramite_historial_estado_nuevo_check CHECK (estado_nuevo IN ({$lista}))");
        DB::statement("ALTER TABLE tramite_historial ADD CONSTRAINT tramite_historial_estado_anterior_check CHECK (estado_anterior IS NULL OR estado_anterior IN ({$lista}))");
    }

    private function quitarRestricciones(): void
    {
        DB::statement('ALTER TABLE tramites DROP CONSTRAINT IF EXISTS tramites_estado_check');
        DB::statement('ALTER TABLE tramite_historial DROP CONSTRAINT IF EXISTS tramite_historial_estado_nuevo_check');
        DB::statement('ALTER TABLE tramite_historial DROP CONSTRAINT IF EXISTS tramite_historial_estado_anterior_check');
    }

    /**
     * @param  list<string>  $estados
     */
    private function lista(array $estados): string
    {
        return "'".implode("','", $estados)."'";
    }
};
