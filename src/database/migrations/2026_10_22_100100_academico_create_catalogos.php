<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogos académicos (doc 13 §1): modalidades, carreras, planes de estudio, materias con créditos
 * y sedes externas (modalidad dual). Puntos 6 y 12 de la visita del 22/10/2026.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modalidades', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 20)->unique();
            $table->string('nombre', 60);
            $table->boolean('requiere_sede_externa')->default(false)->comment('Dual: materias en empresa o sitio');
            $table->timestampsTz();
        });

        Schema::create('carreras', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 20)->unique();
            $table->string('nombre', 150);
            $table->string('nivel', 30)->default('licenciatura');
            $table->boolean('activa')->default(true);
            $table->timestampsTz();
        });

        Schema::create('carrera_modalidad', function (Blueprint $table) {
            $table->foreignId('carrera_id')->constrained('carreras')->cascadeOnDelete();
            $table->foreignId('modalidad_id')->constrained('modalidades')->restrictOnDelete();
            $table->primary(['carrera_id', 'modalidad_id']);
        });

        Schema::create('planes_estudio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carrera_id')->constrained('carreras')->restrictOnDelete();
            $table->string('clave', 30);
            $table->string('nombre', 150);
            $table->date('vigente_desde');
            $table->date('vigente_hasta')->nullable();
            $table->unsignedSmallInteger('total_cuatrimestres');
            $table->decimal('total_creditos', 7, 2);
            $table->boolean('activo')->default(true);
            $table->timestampsTz();
            $table->unique(['carrera_id', 'clave']);
        });

        Schema::create('materias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio')->restrictOnDelete();
            $table->string('clave', 30);
            $table->string('nombre', 150);
            $table->unsignedSmallInteger('cuatrimestre');
            $table->decimal('creditos', 5, 2);
            $table->unsignedSmallInteger('horas_teoria')->default(0);
            $table->unsignedSmallInteger('horas_practica')->default(0);
            $table->boolean('en_sitio')->default(false)->comment('Dual: se cursa en sede externa');
            $table->timestampsTz();
            $table->unique(['plan_estudio_id', 'clave']);
            $table->index(['plan_estudio_id', 'cuatrimestre']);
        });

        Schema::create('sedes_externas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('rfc', 13)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('responsable_nombre', 150)->nullable();
            $table->string('responsable_correo', 150)->nullable();
            $table->string('convenio_folio', 50)->nullable();
            $table->date('convenio_vigente_hasta')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE planes_estudio ADD CONSTRAINT planes_estudio_vigencia_check CHECK (vigente_hasta IS NULL OR vigente_hasta >= vigente_desde)');
        DB::statement('ALTER TABLE planes_estudio ADD CONSTRAINT planes_estudio_totales_check CHECK (total_cuatrimestres > 0 AND total_creditos > 0)');
        DB::statement('ALTER TABLE materias ADD CONSTRAINT materias_creditos_check CHECK (creditos > 0)');
        DB::statement('ALTER TABLE materias ADD CONSTRAINT materias_cuatrimestre_check CHECK (cuatrimestre > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('sedes_externas');
        Schema::dropIfExists('materias');
        Schema::dropIfExists('planes_estudio');
        Schema::dropIfExists('carrera_modalidad');
        Schema::dropIfExists('carreras');
        Schema::dropIfExists('modalidades');
    }
};
