<?php

namespace App\Modules\Seguimiento\Http\Controllers;

use App\Core\Enums\EstadoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Http\Controllers\Controller;
use App\Models\Preregistro;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Módulo 3 · Seguimiento de trámites del alumno: lista, detalle con historial,
 * completar la información que pide Servicios Escolares y comprobante imprimible
 * (prototipo: html/formatos.html).
 */
class TramitesAlumnoController extends Controller
{
    public function index(Request $request): View
    {
        return view('modules.seguimiento.tramites', [
            'tramites' => Tramite::query()
                ->where('solicitante_id', $request->user()->id)
                ->with('tipo')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function show(Tramite $tramite): View
    {
        Gate::authorize('view', $tramite);

        $tramite->load(['tipo', 'historial']);
        $ultimo = $tramite->historial->last();

        return view('modules.seguimiento.tramite', [
            'tramite' => $tramite,
            'preregistro' => Preregistro::query()->where('folio', $tramite->folio)->with(['carrera', 'modalidad', 'convocatoria.periodo'])->first(),
            'motivoPendiente' => $tramite->estado === EstadoTramite::EsperaInformacion ? $ultimo?->motivo : null,
            'pasos' => [EstadoTramite::Recibido, EstadoTramite::EnRevision, EstadoTramite::ListoParaEntrega, EstadoTramite::Entregado],
            'documentoEmitido' => DB::table('documentos_emitidos')->where('tramite_id', $tramite->id)->whereNull('revocado_at')->exists(),
        ]);
    }

    public function completar(Request $request, Tramite $tramite, TramiteEstadoService $servicio): RedirectResponse
    {
        Gate::authorize('view', $tramite);

        $datos = $request->validate([
            'respuesta' => ['required', 'string', 'min:5', 'max:2000'],
        ], [], ['respuesta' => 'respuesta']);

        if ($tramite->estado !== EstadoTramite::EsperaInformacion) {
            return back()->withErrors(['respuesta' => 'Este trámite no está esperando información.']);
        }

        // La respuesta del alumno queda en el historial como motivo de la transición.
        $servicio->cambiar($tramite, EstadoTramite::EnRevision, $request->user(), $datos['respuesta']);

        return redirect()->route('alumno.tramites.show', $tramite)->with('status', 'Enviamos tu respuesta. Tu trámite volvió a revisión.');
    }

    public function comprobante(Tramite $tramite): View
    {
        Gate::authorize('view', $tramite);

        $tramite->load(['tipo', 'solicitante.persona', 'historial']);

        return view('modules.seguimiento.comprobante', [
            'tramite' => $tramite,
            'preregistro' => Preregistro::query()->where('folio', $tramite->folio)->with(['carrera', 'modalidad', 'convocatoria.periodo', 'persona'])->first(),
        ]);
    }
}
