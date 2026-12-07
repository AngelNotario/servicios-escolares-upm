<?php

namespace Database\Seeders;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Rol;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Models\User;
use App\Modules\Solicitudes\Services\SolicitudIngresoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Aspirantes FICTICIOS para la exposición (antes ExposicionDemoSeeder del paquete v4 del equipo):
 * 50 cuentas exposicion01@demo.test … exposicion50@demo.test (contraseña: password), cada una con
 * solicitud de ingreso, trámite con folio real SE-AAAA-XXXX e historial (creados con
 * TramiteEstadoService) y 3 documentos en distintos estados. Fechas repartidas en los últimos 50 días.
 */
class DemoExposicionSeeder extends Seeder
{
    public const TOTAL = 50;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoExposicionSeeder solo se ejecuta en local.');
        }
        if (User::query()->where('email', 'exposicion01@demo.test')->exists()) {
            return;
        }

        $convocatoria = DB::table('convocatorias as c')->join('periodos as p', 'p.id', '=', 'c.periodo_id')
            ->where('p.clave', 'DEMO-2027-1')->select('c.id', 'c.periodo_id', 'p.clave as periodo')->first();
        if ($convocatoria === null) {
            throw new RuntimeException('Primero corre DemoAcademicoSeeder (convocatoria demo).');
        }

        $tipo = TipoTramite::query()->where('clave', SolicitudIngresoService::CLAVE_TIPO)->firstOrFail();
        $revisor = User::query()->where('email', 'control.escolar@demo.test')->firstOrFail();
        $carreras = DB::table('carreras')->whereIn('clave', ['DEMO-ISW', 'DEMO-LCA'])->orderBy('clave')->pluck('id')->values();
        $modalidad = DB::table('modalidades')->where('clave', 'escolarizada')->value('id');
        $documentos = DB::table('convocatoria_documentos')->where('convocatoria_id', $convocatoria->id)->orderBy('tipo_documento_id')->limit(3)->pluck('tipo_documento_id');
        $pdf = $this->pdfDemo();
        $tramites = app(TramiteEstadoService::class);
        $nombres = ['Valeria', 'Mateo', 'Camila', 'Diego', 'Lucía', 'Daniel', 'Sofía', 'Emiliano', 'Renata', 'Adrián', 'Elena', 'Gabriel'];
        $recorridos = [
            [],
            [EstadoTramite::EnRevision],
            [EstadoTramite::EnRevision, EstadoTramite::EsperaInformacion],
        ];

        for ($n = 1; $n <= self::TOTAL; $n++) {
            $i = $n - 1;
            DB::transaction(function () use ($n, $i, $nombres, $convocatoria, $tipo, $revisor, $carreras, $modalidad, $documentos, $pdf, $tramites, $recorridos) {
                $fecha = now()->subDays(self::TOTAL - $i)->setTime(9 + $i % 8, ($i * 7) % 60);
                $correo = sprintf('exposicion%02d@demo.test', $n);
                $nombre = $nombres[$i % 12].($n > 12 ? ' '.$n : '');

                $usuario = User::query()->create(['name' => "{$nombre} Ejemplo Demo", 'email' => $correo, 'password' => 'password']);
                $usuario->assignRole(Rol::Alumno->value);

                $persona = DB::table('personas')->insertGetId([
                    'uuid' => (string) Str::uuid(), 'nombres' => $nombre, 'primer_apellido' => 'Ejemplo', 'segundo_apellido' => 'Demo',
                    'fecha_nacimiento' => '2007-01-01', 'sexo' => $i % 2 ? 'H' : 'M', 'correo' => $correo,
                    'entidad_residencia' => 'Tabasco', 'municipio_residencia' => 'Tenosique', 'domicilio' => "Domicilio ficticio {$n}",
                    'codigo_postal' => '86900', 'created_at' => $fecha, 'updated_at' => $fecha,
                ]);
                $usuario->forceFill(['persona_id' => $persona])->save();

                $carrera = $carreras[$i % 2];
                /** @var Tramite $tramite */
                $tramite = $tramites->iniciar($tipo, $usuario, [
                    'convocatoria_id' => $convocatoria->id, 'carrera_id' => $carrera, 'modalidad_id' => $modalidad,
                ], $convocatoria->periodo);
                foreach ($recorridos[$i % 3] as $destino) {
                    $tramites->cambiar($tramite, $destino, $revisor, $destino === EstadoTramite::EsperaInformacion ? 'DEMO: actualizar el documento observado.' : null);
                }

                $preregistro = DB::table('preregistros')->insertGetId([
                    'uuid' => (string) Str::uuid(), 'folio' => $tramite->folio, 'persona_id' => $persona, 'convocatoria_id' => $convocatoria->id,
                    'carrera_id' => $carrera, 'modalidad_id' => $modalidad, 'bachillerato_escuela' => 'Bachillerato ficticio',
                    'bachillerato_promedio' => 7 + ($i % 31) / 10, 'estado' => $i % 3 ? 'en_revision' : 'enviado',
                    'enviado_at' => $fecha, 'created_at' => $fecha, 'updated_at' => $fecha,
                ]);

                foreach ($documentos->values() as $j => $tipoDocumento) {
                    $ruta = "documentos/exposicion/{$n}-{$tipoDocumento}.pdf";
                    Storage::disk('local')->put($ruta, $pdf);
                    $estado = ['pendiente', 'valido', 'rechazado'][($i + $j) % 3];
                    $documento = DB::table('documentos')->insertGetId([
                        'uuid' => (string) Str::uuid(), 'persona_id' => $persona, 'tipo_documento_id' => $tipoDocumento,
                        'origen_tipo' => 'preregistro', 'origen_id' => $preregistro, 'ruta' => $ruta, 'mime' => 'application/pdf',
                        'tamano' => strlen($pdf), 'sha256' => hash('sha256', $pdf), 'estado' => $estado, 'subido_por' => $usuario->id,
                        'created_at' => $fecha, 'updated_at' => $fecha,
                    ]);
                    if ($estado !== 'pendiente') {
                        DB::table('verificaciones_documento')->insert([
                            'documento_id' => $documento, 'metodo' => 'manual', 'resultado' => $estado,
                            'detalle' => json_encode(['observacion' => $estado === 'rechazado' ? 'DEMO: archivo ilegible, volver a cargar.' : 'DEMO: revisión simulada.']),
                            'verificado_por' => $revisor->id, 'created_at' => $fecha,
                        ]);
                    }
                }

                // Fechas repartidas para que el tablero y los historiales se vean realistas (solo datos demo).
                DB::table('tramites')->where('id', $tramite->id)->update(['created_at' => $fecha, 'updated_at' => $fecha->copy()->addHours(2)]);
                DB::table('tramite_historial')->where('tramite_id', $tramite->id)->orderBy('id')->get(['id'])
                    ->each(fn ($h, $k) => DB::table('tramite_historial')->where('id', $h->id)->update(['created_at' => $fecha->copy()->addHours($k)]));
            });
        }
    }

    /** PDF mínimo válido generado en código (las reglas del repo no admiten binarios en Git). */
    private function pdfDemo(): string
    {
        $texto = 'BT /F1 18 Tf 72 760 Td (Documento ficticio de demostracion) Tj 0 -28 Td /F1 12 Tf (Servicios Escolares UPM - sin validez oficial) Tj ET';
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($texto)." >>\nstream\n{$texto}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $desplazamientos = [];
        foreach ($objetos as $k => $objeto) {
            $desplazamientos[] = strlen($pdf);
            $pdf .= ($k + 1)." 0 obj\n{$objeto}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($desplazamientos as $d) {
            $pdf .= sprintf("%010d 00000 n \n", $d);
        }

        return $pdf.'trailer << /Size '.(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
