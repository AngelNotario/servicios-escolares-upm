<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Periodos (cuatrimestres) con sus fechas límite y parámetros académicos versionados por periodo
 * y plan (doc 13 §4). Ningún umbral ni plazo va fijo en el código (regla 14 del prompt maestro).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 20)->unique()->comment('TODO(levantamiento P14): formato oficial');
            $table->string('nombre', 60);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->date('inicio_registro')->nullable();
            $table->date('fin_registro')->nullable()->comment('Corte para la regla de edad (P28)');
            $table->date('inicio_reinscripcion')->nullable();
            $table->date('fin_reinscripcion')->nullable();
            $table->date('inicio_captura')->nullable();
            $table->date('fin_captura')->nullable();
            $table->date('limite_regularizacion')->nullable()->comment('Después pasa a extraordinario (P31)');
            $table->date('inicio_extraordinario')->nullable();
            $table->date('fin_extraordinario')->nullable();
            $table->string('estado', 15)->default('planeado');
            $table->timestampsTz();
        });

        Schema::create('parametros_academicos', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60);
            $table->string('tipo', 10)->comment('entero, decimal, texto, booleano, fecha');
            $table->string('valor', 255)->nullable()->comment('NULL = aún no definido por el área');
            $table->foreignId('plan_estudio_id')->nullable()->constrained('planes_estudio')->restrictOnDelete()->comment('NULL = aplica a todos los planes');
            $table->foreignId('vigente_desde_periodo_id')->nullable()->constrained('periodos')->restrictOnDelete();
            $table->foreignId('vigente_hasta_periodo_id')->nullable()->constrained('periodos')->restrictOnDelete();
            $table->string('descripcion', 255);
            $table->boolean('confirmado')->default(false)->comment('false = supuesto pendiente de validar con Servicios Escolares');
            $table->string('fuente', 120)->nullable()->comment('Acta, visita o pregunta P# que lo sustenta');
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE periodos ADD CONSTRAINT periodos_estado_check CHECK (estado IN ('planeado','en_curso','cerrado'))");
        DB::statement('ALTER TABLE periodos ADD CONSTRAINT periodos_fechas_check CHECK (fecha_fin > fecha_inicio)');
        DB::statement('ALTER TABLE periodos ADD CONSTRAINT periodos_registro_check CHECK (inicio_registro IS NULL OR fin_registro IS NULL OR fin_registro >= inicio_registro)');
        DB::statement('ALTER TABLE periodos ADD CONSTRAINT periodos_reinscripcion_check CHECK (inicio_reinscripcion IS NULL OR fin_reinscripcion IS NULL OR fin_reinscripcion >= inicio_reinscripcion)');
        DB::statement('ALTER TABLE periodos ADD CONSTRAINT periodos_captura_check CHECK (inicio_captura IS NULL OR fin_captura IS NULL OR fin_captura >= inicio_captura)');
        DB::statement("ALTER TABLE parametros_academicos ADD CONSTRAINT parametros_tipo_check CHECK (tipo IN ('entero','decimal','texto','booleano','fecha'))");
        // Un solo valor por clave + plan + periodo de inicio (NULL cuenta como valor: NULLS NOT DISTINCT, PostgreSQL 15+).
        DB::statement('CREATE UNIQUE INDEX parametros_academicos_unico ON parametros_academicos (clave, plan_estudio_id, vigente_desde_periodo_id) NULLS NOT DISTINCT');
    }

    public function down(): void
    {
        Schema::dropIfExists('parametros_academicos');
        Schema::dropIfExists('periodos');
    }
};
