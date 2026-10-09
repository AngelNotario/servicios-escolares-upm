<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tramites', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('folio', 20)->unique();
            $table->foreignId('tipo_tramite_id')->constrained('tipos_tramite')->restrictOnDelete();
            $table->foreignId('solicitante_id')->constrained('users')->restrictOnDelete();
            $table->string('estado', 20);
            $table->string('periodo', 10)->nullable()->comment('TODO(levantamiento): formato del cuatrimestre');
            $table->jsonb('datos')->nullable();
            $table->timestampsTz();

            $table->index(['estado', 'tipo_tramite_id']);
            $table->index('created_at');
        });

        // Estados de la primera versión (5). La migración 000500 los amplía a los 7 acordados (S1-03).
        $estados = "'recibido','en_revision','listo','entregado','rechazado'";
        DB::statement("ALTER TABLE tramites ADD CONSTRAINT tramites_estado_check CHECK (estado IN ({$estados}))");
    }

    public function down(): void
    {
        Schema::dropIfExists('tramites');
    }
};
