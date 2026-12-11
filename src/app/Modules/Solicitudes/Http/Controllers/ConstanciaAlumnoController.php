<?php

namespace App\Modules\Solicitudes\Http\Controllers;

use App\Core\Enums\EstadoTramite;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Http\Controllers\Controller;
use App\Modules\Documentos\Services\EmisionDocumentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Constancia de estudios: el alumno la solicita, Servicios Escolares la emite con folio, QR y
 * SHA-256, y el alumno la descarga desde su trámite.
 */
class ConstanciaAlumnoController extends Controller
{
    public function store(Request $request, TramiteEstadoService $tramites): RedirectResponse
    {
        $usuario = $request->user();
        $alumno = $usuario->persona_id ? DB::table('alumnos')->where('persona_id', $usuario->persona_id)->first() : null;
        if ($alumno === null || $alumno->estatus !== 'activo') {
            return back()->withErrors(['constancia' => 'La constancia de estudios es para alumnos activos con matrícula.']);
        }
        $tipo = TipoTramite::query()->where('clave', 'CONSTANCIA_ESTUDIOS')->where('activo', true)->first();
        if ($tipo === null) {
            return back()->withErrors(['constancia' => 'La constancia en línea no está disponible.']);
        }
        $abierta = Tramite::query()->where('solicitante_id', $usuario->id)->where('tipo_tramite_id', $tipo->id)
            ->whereIn('estado', [EstadoTramite::Recibido->value, EstadoTramite::EnRevision->value, EstadoTramite::EsperaInformacion->value])->first();
        if ($abierta) {
            return redirect()->route('alumno.tramites.show', $abierta)->with('status', 'Ya tienes una constancia en trámite.');
        }

        $tramite = $tramites->iniciar($tipo, $usuario, ['matricula' => $alumno->matricula]);

        return redirect()->route('alumno.tramites.show', $tramite)
            ->with('status', "Constancia solicitada con folio {$tramite->folio}. Servicios Escolares la emite en un plazo de {$tipo->dias_atencion} días hábiles.");
    }

    public function descargar(Request $request, Tramite $tramite, EmisionDocumentoService $emision): Response
    {
        abort_unless($tramite->solicitante_id === $request->user()->id, 403);
        $documento = DB::table('documentos_emitidos')->where('tramite_id', $tramite->id)->whereNull('revocado_at')->orderByDesc('id')->first();
        abort_if($documento === null, 404);
        $contenido = $emision->contenido($documento->codigo_verificacion);
        abort_if($contenido === null, 404);

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="constancia-'.$tramite->folio.'.pdf"',
        ]);
    }
}
