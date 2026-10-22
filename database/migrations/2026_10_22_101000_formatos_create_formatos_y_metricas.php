<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formatos versionados por ciclo (911 y otros, punto 10) y métricas (punto 8):
 * catálogo de definiciones + valores precalculados por la tarea programada (ADR-006: nada en vivo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formatos', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 30)->comment('p. ej. F911');
            $table->string('nombre', 150);
            $table->string('ciclo', 15)->comment('p. ej. 2026-2027');
            $table->unsignedSmallInteger('version')->default(1);
            $table->jsonb('definicion')->comment('Secciones y campos → consulta o métrica que los llena');
            $table->boolean('vigente')->default(false);
            $table->timestampsTz();
            $table->unique(['clave', 'ciclo', 'version']);
        });

        Schema::create('formato_generaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formato_id')->constrained('formatos')->restrictOnDelete();
            $table->foreignId('periodo_id')->nullable()->constrained('periodos')->restrictOnDelete();
            $table->foreignId('generado_por')->constrained('users')->restrictOnDelete();
            $table->string('ruta', 255);
            $table->char('sha256', 64);
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('metricas_definiciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->string('nombre', 150);
            $table->string('descripcion', 500);
            $table->string('formula', 500);
            $table->string('fuente', 255)->comment('Tablas de origen');
            $table->string('unidad', 20);
            $table->string('periodicidad', 15);
            $table->string('modulo', 30);
            $table->boolean('confirmada')->default(false)->comment('P5: validada con el área');
            $table->timestampsTz();
        });

        Schema::create('metricas_valores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metrica_id')->constrained('metricas_definiciones')->cascadeOnDelete();
            $table->foreignId('periodo_id')->nullable()->constrained('periodos')->restrictOnDelete();
            $table->date('fecha');
            $table->string('dimension_clave', 120)->default('total')->comment('p. ej. carrera=ISW;modalidad=dual');
            $table->jsonb('dimension')->nullable();
            $table->decimal('valor', 14, 4);
            $table->timestampTz('calculado_at')->useCurrent();
            $table->unique(['metrica_id', 'fecha', 'dimension_clave']);
            $table->index(['metrica_id', 'periodo_id']);
        });

        DB::statement("ALTER TABLE metricas_definiciones ADD CONSTRAINT metricas_periodicidad_check CHECK (periodicidad IN ('diaria','semanal','mensual','por_periodo'))");
        DB::statement("ALTER TABLE formato_generaciones ADD CONSTRAINT formato_generaciones_sha256_check CHECK (sha256 ~ '^[0-9a-f]{64}$')");
        // Solo una versión vigente por formato y ciclo.
        DB::statement('CREATE UNIQUE INDEX formatos_vigente_unico ON formatos (clave, ciclo) WHERE vigente');
    }

    public function down(): void
    {
        Schema::dropIfExists('metricas_valores');
        Schema::dropIfExists('metricas_definiciones');
        Schema::dropIfExists('formato_generaciones');
        Schema::dropIfExists('formatos');
    }
};
