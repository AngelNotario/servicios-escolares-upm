<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Personas: datos de identidad comunes a aspirantes, alumnos, docentes y personal.
 * Incluye las variables que piden el formato 911 y las métricas (puntos 8 y 10), capturadas desde el pre-registro.
 * Datos personales: protegidos por la ley para sujetos obligados; su consulta se registra en bitácora (doc 14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('curp', 18)->nullable()->unique();
            $table->string('nombres', 100);
            $table->string('primer_apellido', 100);
            $table->string('segundo_apellido', 100)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('sexo', 1)->nullable()->comment('H, M, X (según catálogo del 911, P29)');
            $table->string('nacionalidad', 60)->nullable();
            $table->string('entidad_nacimiento', 60)->nullable();
            $table->string('municipio_residencia', 100)->nullable();
            $table->string('correo', 150)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->boolean('hablante_lengua_indigena')->nullable();
            $table->string('lengua_indigena', 60)->nullable();
            $table->boolean('con_discapacidad')->nullable();
            $table->string('tipo_discapacidad', 100)->nullable();
            $table->timestampsTz();
            $table->index(['primer_apellido', 'segundo_apellido', 'nombres']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('persona_id')->nullable()->unique()->after('id')->constrained('personas')->restrictOnDelete();
            $table->boolean('activo')->default(true)->after('email');
        });

        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_sexo_check CHECK (sexo IS NULL OR sexo IN ('H','M','X'))");
        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_curp_check CHECK (curp IS NULL OR curp ~ '^[A-Z][AEIOUX][A-Z]{2}[0-9]{6}[HMX][A-Z]{5}[A-Z0-9][0-9]$')");
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('persona_id');
            $table->dropColumn('activo');
        });
        Schema::dropIfExists('personas');
    }
};
