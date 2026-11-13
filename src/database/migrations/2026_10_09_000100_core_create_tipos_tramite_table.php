<?php

use App\Core\Enums\EjeTramite;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_tramite', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 50)->unique();
            $table->string('nombre', 150);
            $table->string('eje', 20);
            $table->boolean('activo')->default(true);
            $table->unsignedSmallInteger('dias_atencion')->nullable()->comment('Plazo objetivo en días hábiles; null = sin definir');
            $table->timestampsTz();
        });

        $ejes = "'".implode("','", EjeTramite::valores())."'";
        DB::statement("ALTER TABLE tipos_tramite ADD CONSTRAINT tipos_tramite_eje_check CHECK (eje IN ({$ejes}))");
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_tramite');
    }
};
