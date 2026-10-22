<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M4 · Documentos recibidos, verificaciones, certificados de bachillerato (antifraude, punto 3)
 * y documentos emitidos con SHA-256 (ADR-002).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();
            $table->foreignId('tipo_documento_id')->constrained('tipos_documento')->restrictOnDelete();
            $table->string('origen_tipo', 20)->comment('preregistro, registro, reinscripcion, tramite');
            $table->unsignedBigInteger('origen_id');
            $table->string('ruta', 255)->comment('Disco privado');
            $table->string('mime', 60);
            $table->unsignedInteger('tamano');
            $table->char('sha256', 64);
            $table->string('estado', 15)->default('pendiente');
            $table->foreignId('subido_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['origen_tipo', 'origen_id']);
            $table->index(['persona_id', 'tipo_documento_id']);
            $table->index('sha256');
        });

        Schema::create('verificaciones_documento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('documentos')->restrictOnDelete();
            $table->string('metodo', 20);
            $table->string('resultado', 15);
            $table->jsonb('detalle')->nullable();
            $table->foreignId('verificado_por')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->index('documento_id');
        });

        Schema::create('certificados_bachillerato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->unique()->constrained('documentos')->restrictOnDelete();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();
            $table->string('folio_certificado', 60)->nullable();
            $table->string('escuela_cct', 15)->nullable();
            $table->string('entidad', 60)->nullable();
            $table->date('fecha_emision')->nullable();
            $table->decimal('promedio', 4, 2)->nullable();
            $table->string('estado_verificacion', 20)->default('pendiente');
            $table->string('metodo_verificacion', 30)->nullable()->comment('qr_oficial, consulta_autoridad, modulo_externo, manual');
            $table->string('referencia_externa', 120)->nullable()->comment('Id del módulo externo antifraude (P23)');
            $table->foreignId('verificado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('verificado_at')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestampsTz();
            // Mismo folio presentado por varias personas = señal de alerta: índice para detectarlo rápido.
            $table->index('folio_certificado');
            $table->index('estado_verificacion');
        });

        Schema::create('documentos_emitidos', function (Blueprint $table) {
            $table->id();
            $table->uuid('codigo_verificacion')->unique();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete();
            $table->string('tipo', 40);
            $table->string('ruta', 255);
            $table->char('sha256', 64)->index();
            $table->foreignId('emitido_por')->constrained('users')->restrictOnDelete();
            $table->timestampTz('emitido_at')->useCurrent();
            $table->timestampTz('revocado_at')->nullable();
            $table->text('motivo_revocacion')->nullable();
        });

        DB::statement("ALTER TABLE documentos ADD CONSTRAINT documentos_origen_check CHECK (origen_tipo IN ('preregistro','registro','reinscripcion','tramite'))");
        DB::statement("ALTER TABLE documentos ADD CONSTRAINT documentos_estado_check CHECK (estado IN ('pendiente','valido','rechazado'))");
        DB::statement("ALTER TABLE documentos ADD CONSTRAINT documentos_sha256_check CHECK (sha256 ~ '^[0-9a-f]{64}$')");
        DB::statement("ALTER TABLE verificaciones_documento ADD CONSTRAINT verificaciones_metodo_check CHECK (metodo IN ('curp','codigo_barras','qr','renapo','modulo_externo','manual'))");
        DB::statement("ALTER TABLE verificaciones_documento ADD CONSTRAINT verificaciones_resultado_check CHECK (resultado IN ('valido','rechazado','sospechoso'))");
        DB::statement("ALTER TABLE certificados_bachillerato ADD CONSTRAINT certificados_estado_check CHECK (estado_verificacion IN ('pendiente','verificado','sospechoso','falso'))");
        DB::statement("ALTER TABLE documentos_emitidos ADD CONSTRAINT documentos_emitidos_sha256_check CHECK (sha256 ~ '^[0-9a-f]{64}$')");
        DB::statement('ALTER TABLE documentos_emitidos ADD CONSTRAINT documentos_emitidos_revocacion_check CHECK (revocado_at IS NULL OR motivo_revocacion IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_emitidos');
        Schema::dropIfExists('certificados_bachillerato');
        Schema::dropIfExists('verificaciones_documento');
        Schema::dropIfExists('documentos');
    }
};
