<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tramite_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tramite_id')->constrained('tramites')->restrictOnDelete();
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20);
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->text('motivo')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['tramite_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tramite_historial');
    }
};
