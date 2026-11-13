<?php

namespace Tests\Feature\Alumno;

use App\Models\Convocatoria;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos mínimos FICTICIOS para probar el portal del alumno: una carrera con dos modalidades,
 * un periodo y una convocatoria abierta con dos documentos requeridos.
 */
trait ConDatosDeIngreso
{
    /** @var array{carrera:int, escolarizada:int, mixta:int, dual:int, convocatoria:int} */
    protected array $ingreso;

    protected function prepararIngreso(bool $abierta = true): void
    {
        $t = now();
        $mod = fn (string $c, string $n) => DB::table('modalidades')->insertGetId(['clave' => $c, 'nombre' => $n, 'created_at' => $t, 'updated_at' => $t]);
        $esc = $mod('escolarizada', 'Escolarizada');
        $mix = $mod('mixta', 'Mixta');
        $dual = $mod('dual', 'Dual');
        $carrera = DB::table('carreras')->insertGetId(['clave' => 'T-ISW', 'nombre' => 'Ingeniería de prueba', 'created_at' => $t, 'updated_at' => $t]);
        DB::table('carrera_modalidad')->insert([['carrera_id' => $carrera, 'modalidad_id' => $esc], ['carrera_id' => $carrera, 'modalidad_id' => $mix]]);
        $periodo = DB::table('periodos')->insertGetId(['clave' => 'PRUEBA-2027-ENE', 'nombre' => 'Enero–Abril 2027', 'fecha_inicio' => '2027-01-11', 'fecha_fin' => '2027-04-30', 'created_at' => $t, 'updated_at' => $t]);
        $hoy = now(config('escolares.zona_horaria'));
        $convocatoria = DB::table('convocatorias')->insertGetId([
            'periodo_id' => $periodo, 'nombre' => 'Convocatoria de prueba',
            'fecha_inicio' => $hoy->copy()->subDays(5)->toDateString(),
            'fecha_fin' => $abierta ? $hoy->copy()->addDays(5)->toDateString() : $hoy->copy()->subDay()->toDateString(),
            'activa' => true, 'created_at' => $t, 'updated_at' => $t,
        ]);
        foreach ([['CURP', 'Constancia de CURP', 'curp'], ['ACTA', 'Acta de nacimiento', 'manual']] as [$clave, $nombre, $verif]) {
            $tipo = DB::table('tipos_documento')->insertGetId(['clave' => $clave, 'nombre' => $nombre, 'verificacion_sugerida' => $verif, 'created_at' => $t, 'updated_at' => $t]);
            DB::table('convocatoria_documentos')->insert(['convocatoria_id' => $convocatoria, 'tipo_documento_id' => $tipo]);
        }

        $this->ingreso = ['carrera' => $carrera, 'escolarizada' => $esc, 'mixta' => $mix, 'dual' => $dual, 'convocatoria' => $convocatoria];
        $this->assertSame($abierta, Convocatoria::abierta() !== null);
    }

    /**
     * @return array<string, mixed>
     */
    protected function datosSolicitud(array $cambios = []): array
    {
        return array_merge([
            'nombres' => 'Juan',
            'primer_apellido' => 'Pérez',
            'segundo_apellido' => 'Ruiz',
            'curp' => 'PEPJ900101HCSRRN02',
            'fecha_nacimiento' => '1990-01-01',
            'sexo' => 'H',
            'correo' => 'juan.prueba@example.com',
            'telefono' => '9610000000',
            'entidad_residencia' => 'Chiapas',
            'municipio_residencia' => 'Tuxtla Gutiérrez',
            'domicilio' => 'Calle Uno 123, Centro',
            'codigo_postal' => '29000',
            'bachillerato_escuela' => 'Bachillerato de prueba',
            'bachillerato_promedio' => '8.75',
            'carrera_id' => $this->ingreso['carrera'],
            'modalidad_id' => $this->ingreso['escolarizada'],
            'privacidad' => '1',
        ], $cambios);
    }
}
