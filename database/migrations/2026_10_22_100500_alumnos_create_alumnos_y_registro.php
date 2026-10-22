<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alumnos, registro (paso de aspirante aceptado a alumno inscrito) y reinscripciones.
 * Una sola base (ADR-005): los datos del alumno viven aquí; los módulos los consumen por contrato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('persona_id')->unique()->constrained('personas')->restrictOnDelete();
            $table->string('matricula', 20)->unique();
            $table->foreignId('carrera_id')->constrained('carreras')->restrictOnDelete();
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio')->restrictOnDelete();
            $table->foreignId('modalidad_id')->constrained('modalidades')->restrictOnDelete();
            $table->foreignId('sede_externa_id')->nullable()->constrained('sedes_externas')->restrictOnDelete()->comment('Solo modalidad dual');
            $table->foreignId('periodo_ingreso_id')->constrained('periodos')->restrictOnDelete();
            $table->unsignedSmallInteger('cuatrimestre_actual')->default(1);
            $table->string('estatus', 20)->default('activo');
            $table->string('situacion_academica', 25)->default('regular');
            $table->decimal('creditos_acumulados', 7, 2)->default(0)->comment('Caché; se recalcula al cerrar actas');
            $table->unsignedSmallInteger('reprobadas_acumuladas')->default(0)->comment('Caché; regla de ≥ 4 (doc 13)');
            $table->timestampsTz();
            $table->index(['carrera_id', 'estatus']);
            $table->index('situacion_academica');
        });

        Schema::create('registros', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('preregistro_id')->unique()->constrained('preregistros')->restrictOnDelete();
            $table->foreignId('alumno_id')->nullable()->unique()->constrained('alumnos')->restrictOnDelete()->comment('Se asigna al completar el registro');
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->string('estado', 25)->default('pendiente_documentos');
            $table->boolean('menor_al_corte')->nullable()->comment('Edad calculada a la fecha de corte del periodo (P28)');
            $table->date('fecha_corte_edad')->nullable();
            $table->boolean('candado_certificado')->default(true)->comment('No se completa hasta verificar el certificado (punto 3)');
            $table->timestampTz('completado_at')->nullable();
            $table->timestampsTz();
            $table->index(['periodo_id', 'estado']);
        });

        Schema::create('reinscripciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->foreignId('tramite_id')->nullable()->constrained('tramites')->restrictOnDelete();
            $table->unsignedSmallInteger('cuatrimestre');
            $table->string('estado', 20)->default('iniciada');
            $table->text('motivo_bloqueo')->nullable();
            $table->timestampTz('completada_at')->nullable();
            $table->timestampsTz();
            $table->unique(['alumno_id', 'periodo_id']);
            $table->index(['periodo_id', 'estado']);
        });

        DB::statement("ALTER TABLE alumnos ADD CONSTRAINT alumnos_estatus_check CHECK (estatus IN ('activo','baja_temporal','baja_definitiva','egresado','titulado'))");
        DB::statement("ALTER TABLE alumnos ADD CONSTRAINT alumnos_situacion_check CHECK (situacion_academica IN ('regular','irregular','en_riesgo','reprobacion_acumulada','repite_cuatrimestre'))");
        DB::statement('ALTER TABLE alumnos ADD CONSTRAINT alumnos_contadores_check CHECK (creditos_acumulados >= 0 AND cuatrimestre_actual > 0)');
        DB::statement("ALTER TABLE registros ADD CONSTRAINT registros_estado_check CHECK (estado IN ('pendiente_documentos','en_validacion','completo','cancelado'))");
        DB::statement("ALTER TABLE registros ADD CONSTRAINT registros_completo_check CHECK (estado <> 'completo' OR (alumno_id IS NOT NULL AND candado_certificado = false))");
        DB::statement("ALTER TABLE reinscripciones ADD CONSTRAINT reinscripciones_estado_check CHECK (estado IN ('iniciada','pendiente_documentos','bloqueada','completa','cancelada'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('reinscripciones');
        Schema::dropIfExists('registros');
        Schema::dropIfExists('alumnos');
    }
};
