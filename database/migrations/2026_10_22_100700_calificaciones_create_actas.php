<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Calificaciones (doc 13 §2): grupos, carga del alumno, actas que captura el docente en el portal
 * de docentes, calificaciones y correcciones autorizadas. Viven en la base del sistema (P24, 22/10/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->foreignId('materia_id')->constrained('materias')->restrictOnDelete();
            $table->string('clave', 15);
            $table->foreignId('docente_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('modalidad_id')->constrained('modalidades')->restrictOnDelete();
            $table->foreignId('sede_externa_id')->nullable()->constrained('sedes_externas')->restrictOnDelete();
            $table->unsignedSmallInteger('cupo')->nullable();
            $table->timestampsTz();
            $table->unique(['periodo_id', 'materia_id', 'clave']);
            $table->index(['docente_id', 'periodo_id']);
        });

        Schema::create('inscripciones_materia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->restrictOnDelete();
            $table->foreignId('grupo_id')->constrained('grupos')->restrictOnDelete();
            $table->string('tipo', 15)->default('ordinaria');
            $table->string('estado', 25)->default('inscrita');
            $table->decimal('calificacion_final', 5, 2)->nullable();
            $table->timestampsTz();
            $table->unique(['alumno_id', 'grupo_id']);
            $table->index(['alumno_id', 'estado']);
        });

        Schema::create('actas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_id')->constrained('grupos')->restrictOnDelete();
            $table->string('tipo', 15)->default('ordinaria');
            $table->string('estado', 10)->default('abierta');
            $table->foreignId('cerrada_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('cerrada_at')->nullable();
            $table->timestampsTz();
            $table->unique(['grupo_id', 'tipo']);
            $table->index('estado');
        });

        Schema::create('calificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acta_id')->constrained('actas')->restrictOnDelete();
            $table->foreignId('inscripcion_materia_id')->constrained('inscripciones_materia')->restrictOnDelete();
            $table->decimal('calificacion', 5, 2)->nullable()->comment('NULL = no presentó');
            $table->boolean('no_presento')->default(false);
            $table->foreignId('capturada_por')->constrained('users')->restrictOnDelete();
            $table->ipAddress('capturada_ip')->nullable();
            $table->timestampsTz();
            $table->unique(['acta_id', 'inscripcion_materia_id']);
        });

        Schema::create('correcciones_calificacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calificacion_id')->constrained('calificaciones')->restrictOnDelete();
            $table->decimal('valor_anterior', 5, 2)->nullable();
            $table->decimal('valor_nuevo', 5, 2)->nullable();
            $table->text('motivo');
            $table->string('estado', 12)->default('solicitada');
            $table->foreignId('solicitada_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('autorizada_por')->nullable()->constrained('users')->restrictOnDelete()->comment('P36');
            $table->timestampTz('resuelta_at')->nullable();
            $table->timestampsTz();
        });

        // Escala provisional 0–100 (cubre 0–10 y 0–100); la escala oficial y la mínima aprobatoria son parámetros (P24).
        DB::statement("ALTER TABLE inscripciones_materia ADD CONSTRAINT inscripciones_materia_tipo_check CHECK (tipo IN ('ordinaria','recursamiento'))");
        DB::statement("ALTER TABLE inscripciones_materia ADD CONSTRAINT inscripciones_materia_estado_check CHECK (estado IN ('inscrita','en_curso','acreditada','no_acreditada','regularizada','extraordinario','reprobada_definitiva','baja'))");
        DB::statement('ALTER TABLE inscripciones_materia ADD CONSTRAINT inscripciones_materia_calificacion_check CHECK (calificacion_final IS NULL OR calificacion_final BETWEEN 0 AND 100)');
        DB::statement("ALTER TABLE actas ADD CONSTRAINT actas_tipo_check CHECK (tipo IN ('ordinaria','regularizacion','extraordinario'))");
        DB::statement("ALTER TABLE actas ADD CONSTRAINT actas_estado_check CHECK (estado IN ('abierta','cerrada'))");
        DB::statement("ALTER TABLE actas ADD CONSTRAINT actas_cierre_check CHECK (estado <> 'cerrada' OR (cerrada_por IS NOT NULL AND cerrada_at IS NOT NULL))");
        DB::statement('ALTER TABLE calificaciones ADD CONSTRAINT calificaciones_rango_check CHECK (calificacion IS NULL OR calificacion BETWEEN 0 AND 100)');
        DB::statement('ALTER TABLE calificaciones ADD CONSTRAINT calificaciones_no_presento_check CHECK (NOT no_presento OR calificacion IS NULL)');
        DB::statement("ALTER TABLE correcciones_calificacion ADD CONSTRAINT correcciones_estado_check CHECK (estado IN ('solicitada','autorizada','rechazada'))");
        DB::statement("ALTER TABLE correcciones_calificacion ADD CONSTRAINT correcciones_autorizacion_check CHECK (estado = 'solicitada' OR (autorizada_por IS NOT NULL AND resuelta_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('correcciones_calificacion');
        Schema::dropIfExists('calificaciones');
        Schema::dropIfExists('actas');
        Schema::dropIfExists('inscripciones_materia');
        Schema::dropIfExists('grupos');
    }
};
