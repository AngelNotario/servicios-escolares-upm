<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pre-registro (aspirante) y cambio de carrera durante el ingreso (puntos 5 y 7).
 * El pre-registro es la base del sistema: de aquí nacen el registro, el alumno y las métricas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_documento', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 30)->unique();
            $table->string('nombre', 120);
            $table->string('verificacion_sugerida', 20)->default('manual')->comment('curp, codigo_barras, qr, manual');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();
        });

        Schema::create('convocatorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete()->comment('Periodo de ingreso');
            $table->string('nombre', 150);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('activa')->default(true);
            $table->timestampsTz();
        });

        Schema::create('convocatoria_documentos', function (Blueprint $table) {
            $table->foreignId('convocatoria_id')->constrained('convocatorias')->cascadeOnDelete();
            $table->foreignId('tipo_documento_id')->constrained('tipos_documento')->restrictOnDelete();
            $table->boolean('obligatorio')->default(true);
            $table->string('aplica_a', 10)->default('todos')->comment('todos, menores, mayores (regla de edad, P28)');
            $table->primary(['convocatoria_id', 'tipo_documento_id', 'aplica_a']);
        });

        Schema::create('preregistros', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('folio', 20)->unique();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();
            $table->foreignId('convocatoria_id')->constrained('convocatorias')->restrictOnDelete();
            $table->foreignId('carrera_id')->constrained('carreras')->restrictOnDelete();
            $table->foreignId('modalidad_id')->constrained('modalidades')->restrictOnDelete();
            $table->string('bachillerato_escuela', 150)->nullable();
            $table->string('bachillerato_cct', 15)->nullable()->comment('Clave de centro de trabajo SEP');
            $table->string('bachillerato_entidad', 60)->nullable();
            $table->decimal('bachillerato_promedio', 4, 2)->nullable();
            $table->unsignedSmallInteger('bachillerato_anio_egreso')->nullable();
            $table->string('estado', 15)->default('borrador');
            $table->timestampTz('enviado_at')->nullable();
            $table->timestampTz('resuelto_at')->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_resolucion')->nullable();
            $table->timestampsTz();
            $table->unique(['persona_id', 'convocatoria_id']);
            $table->index(['convocatoria_id', 'estado']);
        });

        Schema::create('cambios_carrera', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preregistro_id')->constrained('preregistros')->restrictOnDelete();
            $table->foreignId('tramite_id')->nullable()->constrained('tramites')->restrictOnDelete();
            $table->foreignId('carrera_origen_id')->constrained('carreras')->restrictOnDelete();
            $table->foreignId('carrera_destino_id')->constrained('carreras')->restrictOnDelete();
            $table->foreignId('modalidad_destino_id')->nullable()->constrained('modalidades')->restrictOnDelete();
            $table->text('motivo')->nullable();
            $table->string('estado', 15)->default('solicitado');
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('resuelto_at')->nullable();
            $table->text('motivo_resolucion')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE tipos_documento ADD CONSTRAINT tipos_documento_verificacion_check CHECK (verificacion_sugerida IN ('curp','codigo_barras','qr','manual'))");
        DB::statement('ALTER TABLE convocatorias ADD CONSTRAINT convocatorias_fechas_check CHECK (fecha_fin >= fecha_inicio)');
        DB::statement("ALTER TABLE convocatoria_documentos ADD CONSTRAINT convocatoria_documentos_aplica_check CHECK (aplica_a IN ('todos','menores','mayores'))");
        DB::statement("ALTER TABLE preregistros ADD CONSTRAINT preregistros_estado_check CHECK (estado IN ('borrador','enviado','en_revision','aceptado','rechazado','cancelado'))");
        DB::statement('ALTER TABLE preregistros ADD CONSTRAINT preregistros_promedio_check CHECK (bachillerato_promedio IS NULL OR bachillerato_promedio BETWEEN 0 AND 100)');
        DB::statement("ALTER TABLE cambios_carrera ADD CONSTRAINT cambios_carrera_estado_check CHECK (estado IN ('solicitado','aprobado','rechazado','cancelado'))");
        DB::statement('ALTER TABLE cambios_carrera ADD CONSTRAINT cambios_carrera_distinta_check CHECK (carrera_origen_id <> carrera_destino_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cambios_carrera');
        Schema::dropIfExists('preregistros');
        Schema::dropIfExists('convocatoria_documentos');
        Schema::dropIfExists('convocatorias');
        Schema::dropIfExists('tipos_documento');
    }
};
