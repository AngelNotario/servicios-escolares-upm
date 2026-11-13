<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo 1 · Solicitud de ingreso (prototipo de José Alberto Hernández Silva).
 * - Domicilio del aspirante, que pide la solicitud de ingreso y no estaba en `personas`.
 * - `tramites.periodo` pasa de 10 a 20 caracteres, igual que `periodos.clave` (antes una clave
 *   larga de periodo rompía el alta del trámite).
 * - Tipo de trámite del sistema «Solicitud de ingreso»: lo necesita el portal del alumno
 *   para crear el trámite con folio. Va en migración (no en seeder) porque el entorno de
 *   pruebas solo corre migraciones al desplegar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->string('entidad_residencia', 60)->nullable()->after('municipio_residencia');
            $table->string('domicilio', 200)->nullable()->after('entidad_residencia');
            $table->string('codigo_postal', 5)->nullable()->after('domicilio');
        });

        Schema::table('tramites', function (Blueprint $table) {
            $table->string('periodo', 20)->nullable()->change();
        });

        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_codigo_postal_check CHECK (codigo_postal IS NULL OR codigo_postal ~ '^[0-9]{5}$')");

        DB::table('tipos_tramite')->insertOrIgnore([
            'clave' => 'INGRESO_SOLICITUD',
            'nombre' => 'Solicitud de ingreso',
            'eje' => 'ingreso',
            'activo' => true,
            'dias_atencion' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // El tipo de trámite se queda si ya tiene trámites (FK RESTRICT); si no, se borra.
        DB::table('tipos_tramite')
            ->where('clave', 'INGRESO_SOLICITUD')
            ->whereNotExists(fn ($q) => $q->from('tramites')->whereColumn('tramites.tipo_tramite_id', 'tipos_tramite.id'))
            ->delete();

        // La columna periodo se queda en 20: reducirla podría truncar datos existentes.
        DB::statement('ALTER TABLE personas DROP CONSTRAINT IF EXISTS personas_codigo_postal_check');
        Schema::table('personas', function (Blueprint $table) {
            $table->dropColumn(['entidad_residencia', 'domicilio', 'codigo_postal']);
        });
    }
};
