<?php

namespace App\Modules\Solicitudes\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Convocatoria;
use App\Models\Preregistro;
use App\Modules\Solicitudes\Http\Requests\SolicitudIngresoRequest;
use App\Modules\Solicitudes\Services\SolicitudIngresoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Módulo 1 · Solicitud de ingreso del aspirante (prototipo: html/solicitud.html).
 */
class SolicitudIngresoController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $convocatoria = Convocatoria::abierta();
        $persona = $request->user()->persona;

        if ($convocatoria && $persona) {
            $existente = Preregistro::query()
                ->where('persona_id', $persona->id)
                ->where('convocatoria_id', $convocatoria->id)
                ->first();
            $tramite = $existente?->tramite();
            if ($tramite) {
                return redirect()->route('alumno.tramites.show', $tramite)
                    ->with('status', 'Ya enviaste tu solicitud de ingreso; aquí puedes darle seguimiento.');
            }
        }

        return view('modules.solicitudes.ingreso', [
            'convocatoria' => $convocatoria?->load('periodo'),
            'persona' => $persona,
            // Solo programas con al menos una modalidad configurada en /admin (P39).
            'carreras' => Carrera::query()->where('activa', true)->whereHas('modalidades')->with('modalidades')->orderBy('nombre')->get(),
            'entidades' => SolicitudIngresoRequest::ENTIDADES,
        ]);
    }

    public function store(SolicitudIngresoRequest $request, SolicitudIngresoService $servicio): RedirectResponse
    {
        $convocatoria = Convocatoria::abierta();
        if ($convocatoria === null) {
            return back()->withInput()->withErrors(['solicitud' => 'No hay una convocatoria de ingreso abierta.']);
        }

        $preregistro = $servicio->registrar($request->user(), $convocatoria->load('periodo'), $request->validated());

        return redirect()->route('alumno.tramites.show', $preregistro->tramite())
            ->with('status', "Solicitud enviada. Tu folio es {$preregistro->folio}. Ahora sube tus documentos.");
    }
}
