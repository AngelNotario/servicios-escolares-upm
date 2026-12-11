<?php

namespace App\Modules\Documentos\Services;

use App\Core\Contracts\EmisionDocumentoContract;
use App\Core\Dto\DocumentoEmitidoDto;
use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Permiso;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Core\Support\PdfSimple;
use App\Models\User;
use App\Modules\Seguridad\Services\BitacoraCambios;
use DateTimeImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Documentos emitidos con folio, código QR y SHA-256 (ADR-002; aprobado por Servicios Escolares,
 * 11/12/2026). Cualquiera puede verificar en /verificar/{código} o subiendo el PDF: se compara su
 * SHA-256 con el registrado al emitirlo. Un documento revocado deja de ser válido.
 */
class EmisionDocumentoService implements EmisionDocumentoContract
{
    public const CONSTANCIA = 'constancia_estudios';

    public const DISCO = 'local';

    public function __construct(
        private readonly TramiteEstadoService $tramites,
        private readonly BitacoraCambios $bitacora,
    ) {}

    public function emitir(Tramite $tramite, string $tipo, User $emisor): DocumentoEmitidoDto
    {
        if (! $emisor->can(Permiso::DocumentosEmitir->value) || ! $emisor->can(Permiso::TramitesValidar->value)) {
            throw new AuthorizationException('No tienes permiso para emitir documentos.');
        }
        if ($tipo !== self::CONSTANCIA || $tramite->tipo?->clave !== 'CONSTANCIA_ESTUDIOS') {
            throw ValidationException::withMessages(['documento' => 'Este trámite no emite una constancia de estudios.']);
        }
        if ($tramite->estado !== EstadoTramite::EnRevision) {
            throw ValidationException::withMessages(['documento' => 'La constancia se emite con el trámite en revisión.']);
        }

        $alumno = DB::table('alumnos as a')
            ->join('personas as p', 'p.id', '=', 'a.persona_id')
            ->join('carreras as c', 'c.id', '=', 'a.carrera_id')
            ->join('modalidades as m', 'm.id', '=', 'a.modalidad_id')
            ->join('users as u', 'u.persona_id', '=', 'a.persona_id')
            ->where('u.id', $tramite->solicitante_id)
            ->first(['a.matricula', 'a.cuatrimestre_actual', 'a.estatus', 'a.creditos_acumulados', 'p.nombres', 'p.primer_apellido', 'p.segundo_apellido', 'p.curp', 'c.nombre as carrera', 'c.clave_dgp', 'm.nombre as modalidad']);
        if ($alumno === null) {
            throw ValidationException::withMessages(['documento' => 'El solicitante no tiene matrícula; no se puede emitir la constancia.']);
        }
        if ($alumno->estatus !== 'activo') {
            throw ValidationException::withMessages(['documento' => 'El alumno no está activo ('.str_replace('_', ' ', $alumno->estatus).').']);
        }

        $codigo = (string) Str::uuid();
        $url = route('verificar.mostrar', $codigo);
        $ahora = now(config('escolares.zona_horaria'));
        $pdf = $this->constancia($alumno, $tramite->folio, $codigo, $url, $ahora);
        $sha = hash('sha256', $pdf);
        $ruta = "emitidos/{$codigo}.pdf";

        return DB::transaction(function () use ($tramite, $emisor, $codigo, $url, $pdf, $sha, $ruta, $alumno): DocumentoEmitidoDto {
            Storage::disk(self::DISCO)->put($ruta, $pdf);
            $id = DB::table('documentos_emitidos')->insertGetId([
                'codigo_verificacion' => $codigo, 'tramite_id' => $tramite->id, 'tipo' => self::CONSTANCIA,
                'ruta' => $ruta, 'sha256' => $sha, 'emitido_por' => $emisor->id, 'emitido_at' => now(),
            ]);
            $this->bitacora->registrar('documentos_emitidos', $id, 'crear', [
                'codigo_verificacion' => ['anterior' => null, 'nuevo' => $codigo],
                'sha256' => ['anterior' => null, 'nuevo' => $sha],
            ], $emisor, null, "Constancia de estudios de {$alumno->matricula} (folio {$tramite->folio})");

            $this->tramites->cambiar($tramite, EstadoTramite::ListoParaEntrega, $emisor, "Constancia emitida. Código de verificación {$codigo}.");

            return new DocumentoEmitidoDto($codigo, $tramite->folio, self::CONSTANCIA, $sha, new DateTimeImmutable, false, $url);
        });
    }

    public function verificarPorCodigo(string $codigo): ?DocumentoEmitidoDto
    {
        if (! Str::isUuid($codigo)) {
            return null;
        }

        return $this->dto(DB::table('documentos_emitidos as d')->join('tramites as t', 't.id', '=', 'd.tramite_id')
            ->where('d.codigo_verificacion', $codigo)->first(['d.*', 't.folio']));
    }

    public function verificarPorArchivo(string $rutaTemporal): ?DocumentoEmitidoDto
    {
        $sha = hash_file('sha256', $rutaTemporal);

        return $sha === false ? null : $this->dto(DB::table('documentos_emitidos as d')->join('tramites as t', 't.id', '=', 'd.tramite_id')
            ->where('d.sha256', $sha)->orderByDesc('d.id')->first(['d.*', 't.folio']));
    }

    public function revocar(string $codigo, string $motivo, User $por): void
    {
        if (! $por->can(Permiso::DocumentosRevocar->value)) {
            throw new AuthorizationException('No tienes permiso para revocar documentos.');
        }
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => 'Escribe el motivo de la revocación.']);
        }

        DB::transaction(function () use ($codigo, $motivo, $por): void {
            $documento = DB::table('documentos_emitidos')->where('codigo_verificacion', $codigo)->lockForUpdate()->first();
            if ($documento === null) {
                abort(404);
            }
            if ($documento->revocado_at !== null) {
                throw ValidationException::withMessages(['motivo' => 'El documento ya estaba revocado.']);
            }
            DB::table('documentos_emitidos')->where('id', $documento->id)->update(['revocado_at' => now(), 'motivo_revocacion' => $motivo]);
            $this->bitacora->registrar('documentos_emitidos', (int) $documento->id, 'actualizar', ['revocado_at' => ['anterior' => null, 'nuevo' => now()->toIso8601String()]], $por, null, $motivo);
        });
    }

    public function contenido(string $codigo): ?string
    {
        $ruta = DB::table('documentos_emitidos')->where('codigo_verificacion', $codigo)->value('ruta');

        return $ruta && Storage::disk(self::DISCO)->exists($ruta) ? Storage::disk(self::DISCO)->get($ruta) : null;
    }

    private function dto(?object $fila): ?DocumentoEmitidoDto
    {
        return $fila === null ? null : new DocumentoEmitidoDto(
            $fila->codigo_verificacion, $fila->folio, $fila->tipo, $fila->sha256,
            new DateTimeImmutable((string) $fila->emitido_at), $fila->revocado_at !== null, route('verificar.mostrar', $fila->codigo_verificacion),
        );
    }

    private function constancia(object $alumno, string $folio, string $codigo, string $url, Carbon $fecha): string
    {
        $nombre = trim("{$alumno->nombres} {$alumno->primer_apellido} {$alumno->segundo_apellido}");
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $fechaLarga = $fecha->day.' de '.$meses[$fecha->month - 1].' de '.$fecha->year;

        $pdf = (new PdfSimple)
            ->texto(72, 740, 'UNIVERSIDAD POLITÉCNICA MESOAMERICANA', 14, true)
            ->texto(72, 722, 'Departamento de Servicios Escolares', 11)
            ->linea(72, 712, 540, 712)
            ->texto(72, 680, 'CONSTANCIA DE ESTUDIOS', 16, true)
            ->texto(72, 660, "Folio del trámite: {$folio}", 10);

        $y = $pdf->parrafo(72, 625, 468, 'A QUIEN CORRESPONDA:', 11);
        $y = $pdf->parrafo(72, $y - 8, 468,
            "Se hace constar que {$nombre}, con matrícula {$alumno->matricula} y CURP {$alumno->curp}, es alumno(a) "
            ."activo(a) del programa {$alumno->carrera}".($alumno->clave_dgp ? " (clave {$alumno->clave_dgp})" : '')
            .", en modalidad {$alumno->modalidad}, y cursa el {$alumno->cuatrimestre_actual}.º cuatrimestre.", 11);
        $y = $pdf->parrafo(72, $y - 8, 468, "Se extiende la presente a petición del interesado(a) el {$fechaLarga}, para los fines que le convengan.", 11);

        $pdf->texto(72, 300, 'Verificación', 11, true)
            ->parrafo(72, 284, 300, "Este documento se puede verificar escaneando el código QR o en {$url}. "
                ."Código de verificación: {$codigo}. Si el PDF fue modificado, la verificación por archivo no lo reconocerá.", 9, 1.4);
        $pdf->qr($url, 400, 170, 140)
            ->linea(72, 120, 540, 120, 0.5)
            ->texto(72, 104, 'Documento emitido electrónicamente por el Sistema de Servicios Escolares de la UPM.', 8);

        return $pdf->generar();
    }
}
