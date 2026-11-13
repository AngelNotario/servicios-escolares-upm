<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alertas (doc 13 §5, punto 13). La tarea programada diaria es idempotente gracias a clave_unica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 40);
            $table->string('severidad', 10)->default('aviso');
            $table->foreignId('persona_id')->nullable()->constrained('personas')->restrictOnDelete();
            $table->foreignId('alumno_id')->nullable()->constrained('alumnos')->restrictOnDelete();
            $table->foreignId('periodo_id')->nullable()->constrained('periodos')->restrictOnDelete();
            $table->string('referencia_tipo', 40)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('mensaje', 500);
            $table->string('estado', 12)->default('abierta');
            $table->string('clave_unica', 150)->unique()->comment('tipo:referencia:periodo — evita duplicados al reejecutar');
            $table->foreignId('atendida_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('atendida_at')->nullable();
            $table->text('nota_atencion')->nullable();
            $table->timestampsTz();
            $table->index(['estado', 'tipo']);
            $table->index(['alumno_id', 'estado']);
        });

        DB::statement("ALTER TABLE alertas ADD CONSTRAINT alertas_tipo_check CHECK (tipo IN ('inscripcion_incompleta','reinscripcion_incompleta','acta_sin_cerrar','regularizacion_por_vencer','recuperacion_por_vencer','riesgo_academico','reprobacion_acumulada','certificado_sospechoso','intentos_acceso'))");
        DB::statement("ALTER TABLE alertas ADD CONSTRAINT alertas_severidad_check CHECK (severidad IN ('info','aviso','critica'))");
        DB::statement("ALTER TABLE alertas ADD CONSTRAINT alertas_estado_check CHECK (estado IN ('abierta','atendida','descartada'))");
        DB::statement("ALTER TABLE alertas ADD CONSTRAINT alertas_atencion_check CHECK (estado = 'abierta' OR (atendida_por IS NOT NULL AND atendida_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
