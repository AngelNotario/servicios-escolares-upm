<?php

use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Respuestas de Servicios Escolares del 10–11/12/2026 y documentos entregados (docs/sistema/16):
 * "Normas generales para el acceso, tránsito, permanencia y egreso" (2024), reporte de planes de la
 * Dirección General de Profesiones y el concentrado DSE-RG-14.
 *
 * Estructura (corre siempre):
 * - tramites.canal (en línea / presencial) y tramites.vence_el (plazo en días hábiles).
 * - alumnos: inscripción condicionada y fecha límite para el certificado de bachillerato (6 meses).
 * - correcciones de calificación: docente solicita → Secretaría Académica autoriza → Servicios Escolares aplica.
 * - carreras: clave oficial de la Dirección General de Profesiones (programa y salida TSU).
 * - Tipos de trámite de reinscripción y constancia de estudios; tipos de documento del formulario real.
 *
 * Datos (no corren en pruebas; no pisan lo editado por el administrador): parámetros confirmados,
 * claves oficiales, modalidad escolarizada, plan de estudios y el enlace de pre-registro inactivo.
 */
return new class extends Migration
{
    private const FUENTE_SE = 'Servicios Escolares, 11/12/2026';

    private const FUENTE_NORMAS = 'Normas generales del Subsistema Tecnológico (2024)';

    public function up(): void
    {
        Schema::table('tramites', function (Blueprint $table) {
            $table->string('canal', 12)->default('en_linea')->after('estado');
            $table->date('vence_el')->nullable()->after('canal')->comment('Plazo en días hábiles del estado actual');
            $table->index('vence_el');
        });
        DB::statement("ALTER TABLE tramites ADD CONSTRAINT tramites_canal_check CHECK (canal IN ('en_linea','presencial'))");

        Schema::table('alumnos', function (Blueprint $table) {
            $table->boolean('inscripcion_condicionada')->default(false)->after('estatus');
            $table->date('certificado_limite')->nullable()->after('inscripcion_condicionada')->comment('Fecha límite para entregar el certificado de bachillerato');
        });
        DB::statement('ALTER TABLE alumnos ADD CONSTRAINT alumnos_condicionada_check CHECK (NOT inscripcion_condicionada OR certificado_limite IS NOT NULL)');

        Schema::table('correcciones_calificacion', function (Blueprint $table) {
            $table->foreignId('aplicada_por')->nullable()->after('autorizada_por')->constrained('users')->restrictOnDelete();
            $table->timestampTz('aplicada_at')->nullable()->after('resuelta_at');
            $table->text('motivo_resolucion')->nullable()->after('motivo');
        });
        DB::statement('ALTER TABLE correcciones_calificacion DROP CONSTRAINT correcciones_estado_check');
        DB::statement("ALTER TABLE correcciones_calificacion ADD CONSTRAINT correcciones_estado_check CHECK (estado IN ('solicitada','autorizada','rechazada','aplicada'))");
        DB::statement("ALTER TABLE correcciones_calificacion ADD CONSTRAINT correcciones_aplicacion_check CHECK (estado <> 'aplicada' OR (aplicada_por IS NOT NULL AND aplicada_at IS NOT NULL))");
        DB::statement("CREATE UNIQUE INDEX correcciones_una_abierta ON correcciones_calificacion (calificacion_id) WHERE estado IN ('solicitada','autorizada')");

        Schema::table('carreras', function (Blueprint $table) {
            $table->string('clave_dgp', 10)->nullable()->after('clave')->comment('Clave de carrera ante la Dirección General de Profesiones');
            $table->string('clave_dgp_tsu', 10)->nullable()->after('salida_tsu');
        });

        $ahora = now();
        foreach ([
            ['REINSCRIPCION', 'Reinscripción', 'reinscripcion', 3],
            ['CONSTANCIA_ESTUDIOS', 'Constancia de estudios', 'calificaciones', 2],
        ] as [$clave, $nombre, $eje, $dias]) {
            DB::table('tipos_tramite')->insertOrIgnore([
                'clave' => $clave, 'nombre' => $nombre, 'eje' => $eje, 'activo' => true, 'dias_atencion' => $dias,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }
        // "De 1 a 3 días hábiles dependiendo del trámite": la solicitud de ingreso toma el máximo.
        DB::table('tipos_tramite')->where('clave', 'INGRESO_SOLICITUD')->whereNull('dias_atencion')->update(['dias_atencion' => 3]);

        foreach ([
            ['RECIBO_CAJA', 'Recibo de caja validado (pago de inscripción o reinscripción)', 'manual'],
            ['CARTA_TUTOR', 'Carta firmada por madre, padre o tutor (menores de edad)', 'manual'],
            ['CARTA_COMPROMISO', 'Carta compromiso de adeudo de documentos', 'manual'],
            ['COMPROBANTE_SALUD', 'Comprobante, carnet o cartilla de salud vigente', 'manual'],
            ['VIGENCIA_SEGURO', 'Constancia de vigencia de derechos (seguro facultativo o del estudiante)', 'manual'],
            ['KARDEX', 'Kárdex', 'manual'],
            ['CREDENCIAL_ESTUDIANTE', 'Credencial de estudiante', 'manual'],
            ['OFICIO_REINGRESO', 'Oficio de reingreso', 'manual'],
            ['OFICIO_SAC_REINGRESO', 'Oficio de autorización de Secretaría Académica para reingreso', 'manual'],
            ['OFICIO_CAMBIO_GRUPO', 'Oficio de autorización de cambio de grupo o modalidad', 'manual'],
        ] as [$clave, $nombre, $verificacion]) {
            DB::table('tipos_documento')->insertOrIgnore([
                'clave' => $clave, 'nombre' => $nombre, 'verificacion_sugerida' => $verificacion, 'activo' => true,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        if (app()->runningUnitTests()) {
            return;
        }

        (new RolesPermisosSeeder)->run();
        $this->parametros();
        $this->programas();
        $this->formatos();
    }

    private function parametros(): void
    {
        $ahora = now();
        $confirmar = fn (string $clave, string $valor, string $fuente) => DB::table('parametros_academicos')
            ->where('clave', $clave)->whereNull('plan_estudio_id')->whereNull('vigente_desde_periodo_id')
            ->where(fn ($q) => $q->whereNull('valor')->orWhere('confirmado', false))
            ->update(['valor' => $valor, 'confirmado' => true, 'fuente' => $fuente, 'updated_at' => $ahora]);

        $confirmar('escala_calificacion_maxima', '10', self::FUENTE_NORMAS.', norma 25ª');
        $confirmar('calificacion_minima_aprobatoria', '7', self::FUENTE_NORMAS.', norma 25ª; '.self::FUENTE_SE);
        $confirmar('max_reprobadas_acumuladas', '4', self::FUENTE_SE.': baja o repetir cuatrimestre');

        foreach ([
            ['plazo_certificado_meses', 'entero', '6', 'Meses, desde el ingreso, para entregar el certificado de bachillerato (inscripción condicionada)', self::FUENTE_SE.'; normas 9ª y 13ª'],
            ['asistencia_minima_porcentaje', 'entero', '70', 'Porcentaje mínimo de asistencia para tener derecho a evaluación', 'Concentrado DSE-RG-14'],
        ] as [$clave, $tipo, $valor, $descripcion, $fuente]) {
            $existe = DB::table('parametros_academicos')->where('clave', $clave)->whereNull('plan_estudio_id')->whereNull('vigente_desde_periodo_id')->exists();
            if (! $existe) {
                DB::table('parametros_academicos')->insert([
                    'clave' => $clave, 'tipo' => $tipo, 'valor' => $valor, 'descripcion' => $descripcion,
                    'confirmado' => true, 'fuente' => $fuente, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
        }
    }

    private function programas(): void
    {
        $ahora = now();
        $escolarizada = DB::table('modalidades')->where('clave', 'escolarizada')->value('id');

        // Reporte de planes educativos de la Dirección General de Profesiones (institución 270095).
        foreach ([
            'ITIID' => ['592303', '563417'],
            'IMRN' => ['121386', '345409'],
            'IPET' => ['512302', null],
            'LGDT' => ['615382', '634402'],
            'LCIA' => ['621384', '612415'],
        ] as $clave => [$dgp, $dgpTsu]) {
            $carrera = DB::table('carreras')->where('clave', $clave)->first();
            if ($carrera === null) {
                continue;
            }
            if ($carrera->clave_dgp === null) {
                DB::table('carreras')->where('id', $carrera->id)->update([
                    'clave_dgp' => $dgp, 'clave_dgp_tsu' => $dgpTsu,
                    'fuente' => 'Dirección General de Profesiones, reporte de planes (dic 2026)', 'updated_at' => $ahora,
                ]);
            }
            // El reporte registra todos los programas como escolarizados; solo si aún no tiene modalidad.
            if ($escolarizada && ! DB::table('carrera_modalidad')->where('carrera_id', $carrera->id)->exists()) {
                DB::table('carrera_modalidad')->insert(['carrera_id' => $carrera->id, 'modalidad_id' => $escolarizada]);
            }
            // Plan del Nuevo Modelo Educativo (normas 29ª: 10 cuatrimestres, 98.43 + 103.12 + 135.93 créditos).
            if (! DB::table('planes_estudio')->where('carrera_id', $carrera->id)->exists()) {
                DB::table('planes_estudio')->insert([
                    'carrera_id' => $carrera->id, 'clave' => 'NME-2024', 'nombre' => 'Nuevo Modelo Educativo 2024',
                    'vigente_desde' => '2024-09-01', 'total_cuatrimestres' => 10, 'total_creditos' => 337.48,
                    'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
        }
    }

    private function formatos(): void
    {
        // "No hay pre-registro en su página web": el enlace se desactiva (no se borra).
        DB::table('formatos_enlaces')->where('url', 'https://upm.edu.mx/portal/registro.html')->update([
            'activo' => false,
            'descripcion' => 'Servicios Escolares confirmó (11/12/2026) que la página no ofrece pre-registro; la solicitud se hace en este sistema.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS correcciones_una_abierta');
        DB::statement('ALTER TABLE correcciones_calificacion DROP CONSTRAINT IF EXISTS correcciones_aplicacion_check');
        Schema::table('correcciones_calificacion', function (Blueprint $table) {
            $table->dropConstrainedForeignId('aplicada_por');
            $table->dropColumn(['aplicada_at', 'motivo_resolucion']);
        });
        DB::statement('ALTER TABLE alumnos DROP CONSTRAINT IF EXISTS alumnos_condicionada_check');
        Schema::table('alumnos', fn (Blueprint $table) => $table->dropColumn(['inscripcion_condicionada', 'certificado_limite']));
        DB::statement('ALTER TABLE tramites DROP CONSTRAINT IF EXISTS tramites_canal_check');
        Schema::table('tramites', fn (Blueprint $table) => $table->dropColumn(['canal', 'vence_el']));
        Schema::table('carreras', fn (Blueprint $table) => $table->dropColumn(['clave_dgp', 'clave_dgp_tsu']));
        // Tipos de trámite y de documento se quedan: pueden tener registros que dependan de ellos.
    }
};
