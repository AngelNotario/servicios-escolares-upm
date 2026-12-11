<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * DEMO local: un periodo 27-1 con la reinscripción abierta para probar el trámite con alumno@demo.test.
 * Idempotente; no corre en producción.
 */
class DemoReinscripcionSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoReinscripcionSeeder no se ejecuta en producción.');
        }
        $hoy = now(config('escolares.zona_horaria'));
        DB::table('periodos')->insertOrIgnore([
            'clave' => '27-1', 'nombre' => 'Enero–Abril 2027 (demo)',
            'fecha_inicio' => '2027-01-11', 'fecha_fin' => '2027-04-30',
            'inicio_reinscripcion' => $hoy->copy()->subDays(3)->toDateString(),
            'fin_reinscripcion' => $hoy->copy()->addDays(30)->toDateString(),
            'estado' => 'planeado', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
