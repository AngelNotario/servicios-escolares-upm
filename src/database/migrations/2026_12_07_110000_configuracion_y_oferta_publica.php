<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Diseño provisional basado en la información pública de la UPM (docs/sistema/15, ADR-007):
 * todo lo que cambia por ciclo se administra desde /admin, nada queda fijo en el código.
 *
 * - carreras: salida TSU, página oficial y fuente del dato.
 * - convocatorias: descripción (condiciones publicadas) y página oficial.
 * - formatos_enlaces: formatos descargables y enlaces oficiales con versión y vigencia.
 * - Datos iniciales tomados de upm.edu.mx (consulta del 19/11/2026): los cinco programas con su salida
 *   TSU, documentos que pide la web y formatos/enlaces publicados. Las claves de programa son
 *   provisionales (P40) y las modalidades por programa no se asignan hasta confirmarlas (P39).
 *   Solo se insertan si no existen: lo que el administrador edite no se sobrescribe.
 */
return new class extends Migration
{
    private const FUENTE = 'upm.edu.mx, consultado el 19/11/2026';

    public function up(): void
    {
        Schema::table('carreras', function (Blueprint $table) {
            $table->string('salida_tsu', 150)->nullable()->after('nivel');
            $table->string('url_oficial', 300)->nullable()->after('salida_tsu');
            $table->string('fuente', 150)->nullable()->after('url_oficial');
        });

        Schema::table('convocatorias', function (Blueprint $table) {
            $table->text('descripcion')->nullable()->after('nombre');
            $table->string('url_oficial', 300)->nullable()->after('descripcion');
        });

        Schema::create('formatos_enlaces', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 30)->nullable()->unique();
            $table->string('nombre', 150);
            $table->string('tipo', 10);
            $table->string('categoria', 60)->nullable();
            $table->string('version', 30)->nullable();
            $table->text('descripcion')->nullable();
            $table->string('url', 300);
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->boolean('activo')->default(true);
            $table->smallInteger('orden')->default(0);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE formatos_enlaces ADD CONSTRAINT formatos_enlaces_tipo_check CHECK (tipo IN ('formato', 'enlace'))");
        DB::statement("ALTER TABLE formatos_enlaces ADD CONSTRAINT formatos_enlaces_url_check CHECK (url ~ '^https?://')");
        DB::statement('ALTER TABLE formatos_enlaces ADD CONSTRAINT formatos_enlaces_vigencia_check CHECK (vigente_desde IS NULL OR vigente_hasta IS NULL OR vigente_hasta >= vigente_desde)');

        if (app()->runningUnitTests()) {
            return; // las pruebas preparan sus propios datos
        }

        $this->datosIniciales();
    }

    private function datosIniciales(): void
    {
        $ahora = now();

        foreach ([
            ['ITIID', 'Ingeniería en Tecnologías de la Información e Innovación Digital', 'ingenieria', 'Desarrollo de Software Multiplataforma', 'https://upm.edu.mx/portal/itiiid.html'],
            ['IMRN', 'Ingeniería en Manejo de Recursos Naturales', 'ingenieria', 'Protección y Conservación Ambiental', 'https://upm.edu.mx/portal/manejo-recursos.html'],
            ['IPET', 'Ingeniería Petrolera', 'ingenieria', 'Perforación y Servicios a Pozos', 'https://upm.edu.mx/portal/petrolera.html'],
            ['LGDT', 'Licenciatura en Gestión y Desarrollo Turístico', 'licenciatura', 'Turismo', 'https://upm.edu.mx/portal/turismo.html'],
            ['LCIA', 'Licenciatura en Comercio Internacional y Aduanas', 'licenciatura', 'Clasificación Arancelaria y Despacho Aduanero', 'https://upm.edu.mx/portal/comercio.html'],
        ] as [$clave, $nombre, $nivel, $tsu, $url]) {
            DB::table('carreras')->insertOrIgnore([
                'clave' => $clave, 'nombre' => $nombre, 'nivel' => $nivel, 'salida_tsu' => $tsu, 'url_oficial' => $url,
                'fuente' => self::FUENTE.' (clave provisional, P40)', 'activa' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        foreach ([
            ['CERT_MEDICO', 'Certificado médico (expedido por una dependencia de gobierno)', 'manual'],
            ['CERTIFICACION_BACH', 'Certificación del certificado de bachillerato', 'manual'],
            ['CONSTANCIA_TERMINACION', 'Constancia de terminación de estudios de bachillerato', 'manual'],
            ['CERT_DISCAPACIDAD', 'Certificado de discapacidad (cuando aplique)', 'manual'],
        ] as [$clave, $nombre, $verificacion]) {
            DB::table('tipos_documento')->insertOrIgnore([
                'clave' => $clave, 'nombre' => $nombre, 'verificacion_sugerida' => $verificacion, 'activo' => true,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        $orden = 0;
        foreach ([
            ['SAC-RG-07', 'Solicitud para regularizar asignaturas', 'formato', 'Servicios Escolares', null, 'Formato en Word publicado por Servicios Escolares.', 'https://upm.edu.mx/portal/assets/docs/SAC-RG-07-Solicitud-para-Regularizar-Asignaturas.docx', null, null, true],
            ['DSE-RG-02', 'Solicitud de servicio', 'formato', 'Servicios Escolares', 'V4 2026', 'Formato en Word publicado por Servicios Escolares.', 'https://upm.edu.mx/portal/assets/docs/DSE-RG-02-Solicitud-de-Servicio-V4-2026.docx', null, null, true],
            [null, 'Servicios Escolares (página oficial)', 'enlace', 'Servicios Escolares', null, 'Inscripción, reinscripción y requisitos. Los trámites se realizan en la oficina de enlace.', 'https://upm.edu.mx/portal/servicios-escolares.html', null, null, true],
            [null, 'Admisiones y convocatoria vigente', 'enlace', 'Admisión', null, 'Convocatoria, fechas y documentos publicados por la universidad.', 'https://upm.edu.mx/portal/admisiones.html', null, null, true],
            [null, 'Pre-registro en línea (sitio de la UPM)', 'enlace', 'Admisión', null, 'Pre-registro publicado en el portal institucional (relación con este sistema por confirmar, P38).', 'https://upm.edu.mx/portal/registro.html', null, null, true],
            [null, 'Tabulador de trámites y servicios 2026', 'enlace', 'Servicios Escolares', '2026', 'Costos vigentes de febrero 2026 a enero 2027. Confirmar con Servicios Escolares antes de pagar.', 'https://upm.edu.mx/portal/assets/img/precios_upm2026.webp', '2026-02-01', '2027-01-31', true],
            [null, 'Trámite de cédula profesional', 'enlace', 'Titulación', null, 'Trámite oficial en gob.mx.', 'https://www.gob.mx/cedulaprofesional', null, null, true],
            [null, 'Consulta de cédula profesional', 'enlace', 'Titulación', null, 'Inactivo hasta verificar: la dirección publicada pertenece a otra institución (P41).', 'https://www.gob.mx/universidadnaval/acciones-y-programas/consulta-de-cedula-profesional', null, null, false],
        ] as [$clave, $nombre, $tipo, $categoria, $version, $descripcion, $url, $desde, $hasta, $activo]) {
            $existe = DB::table('formatos_enlaces')->where('url', $url)->exists();
            if (! $existe) {
                DB::table('formatos_enlaces')->insert([
                    'clave' => $clave, 'nombre' => $nombre, 'tipo' => $tipo, 'categoria' => $categoria, 'version' => $version,
                    'descripcion' => $descripcion, 'url' => $url, 'vigente_desde' => $desde, 'vigente_hasta' => $hasta,
                    'activo' => $activo, 'orden' => $orden, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
            $orden += 10;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('formatos_enlaces');
        Schema::table('convocatorias', fn (Blueprint $table) => $table->dropColumn(['descripcion', 'url_oficial']));
        Schema::table('carreras', fn (Blueprint $table) => $table->dropColumn(['salida_tsu', 'url_oficial', 'fuente']));
        // Los programas y tipos de documento iniciales se quedan: pueden tener registros que dependan de ellos.
    }
};
