<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Regularidad académica (doc 13 §4, punto 11): historial de situación, casos de reprobación
 * acumulada (automáticos y manuales) y plazos de recuperación.
 */
return new class extends Migration
{
    private const SITUACIONES = "'regular','irregular','en_riesgo','reprobacion_acumulada','repite_cuatrimestre'";

    public function up(): void
    {
        Schema::create('situacion_academica_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->restrictOnDelete();
            $table->foreignId('periodo_id')->nullable()->constrained('periodos')->restrictOnDelete();
            $table->string('situacion_anterior', 25)->nullable();
            $table->string('situacion_nueva', 25);
            $table->string('origen', 10)->comment('automatico, manual');
            $table->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete()->comment('NULL si fue automático');
            $table->text('motivo')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['alumno_id', 'created_at']);
        });

        Schema::create('casos_academicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->string('tipo', 25);
            $table->string('origen', 10);
            $table->foreignId('abierto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('estado', 12)->default('abierto');
            $table->string('resolucion', 30)->nullable()->comment('P30: repetir_cuatrimestre, baja, excepcion, otra');
            $table->text('condiciones')->nullable()->comment('Condiciones para repetir cuatrimestre');
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('resuelto_at')->nullable();
            $table->timestampsTz();
            $table->index(['estado', 'tipo']);
        });

        Schema::create('recuperaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->restrictOnDelete();
            $table->foreignId('inscripcion_materia_id')->constrained('inscripciones_materia')->restrictOnDelete()->comment('Materia a recuperar');
            $table->foreignId('reinscripcion_id')->nullable()->constrained('reinscripciones')->restrictOnDelete();
            $table->date('fecha_limite_inicio')->comment('Reinscripción + X días (parámetro dias_max_inicio_recuperacion, P30)');
            $table->timestampTz('iniciada_at')->nullable();
            $table->string('estado', 12)->default('pendiente');
            $table->timestampsTz();
            $table->unique('inscripcion_materia_id');
            $table->index(['estado', 'fecha_limite_inicio']);
        });

        DB::statement('ALTER TABLE situacion_academica_historial ADD CONSTRAINT situacion_nueva_check CHECK (situacion_nueva IN ('.self::SITUACIONES.'))');
        DB::statement('ALTER TABLE situacion_academica_historial ADD CONSTRAINT situacion_anterior_check CHECK (situacion_anterior IS NULL OR situacion_anterior IN ('.self::SITUACIONES.'))');
        DB::statement("ALTER TABLE situacion_academica_historial ADD CONSTRAINT situacion_origen_check CHECK (origen IN ('automatico','manual') AND (origen = 'automatico' OR usuario_id IS NOT NULL))");
        DB::statement("ALTER TABLE casos_academicos ADD CONSTRAINT casos_tipo_check CHECK (tipo IN ('reprobacion_acumulada','riesgo','recuperacion_vencida','otro'))");
        DB::statement("ALTER TABLE casos_academicos ADD CONSTRAINT casos_origen_check CHECK (origen IN ('automatico','manual') AND (origen = 'automatico' OR abierto_por IS NOT NULL))");
        DB::statement("ALTER TABLE casos_academicos ADD CONSTRAINT casos_estado_check CHECK (estado IN ('abierto','en_revision','resuelto'))");
        DB::statement("ALTER TABLE casos_academicos ADD CONSTRAINT casos_resolucion_check CHECK (estado <> 'resuelto' OR (resolucion IS NOT NULL AND resuelto_por IS NOT NULL AND resuelto_at IS NOT NULL))");
        DB::statement("ALTER TABLE recuperaciones ADD CONSTRAINT recuperaciones_estado_check CHECK (estado IN ('pendiente','iniciada','vencida','completada'))");
        // Evita casos automáticos duplicados del mismo tipo para el mismo alumno y periodo mientras sigan abiertos.
        DB::statement("CREATE UNIQUE INDEX casos_academicos_abierto_unico ON casos_academicos (alumno_id, periodo_id, tipo) WHERE estado <> 'resuelto'");
    }

    public function down(): void
    {
        Schema::dropIfExists('recuperaciones');
        Schema::dropIfExists('casos_academicos');
        Schema::dropIfExists('situacion_academica_historial');
    }
};
