<?php

namespace App\Modules\Solicitudes\Http\Controllers;

use App\Core\Models\Tramite;
use App\Http\Controllers\Controller;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Modules\Documentos\Services\DocumentoService;
use App\Modules\Solicitudes\Services\ReinscripcionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Eje 2 · El alumno solicita su reinscripción y sube los documentos que pide Servicios Escolares.
 */
class ReinscripcionAlumnoController extends Controller
{
    public function index(Request $request, ReinscripcionService $servicio): View
    {
        $alumno = $servicio->alumnoDe($request->user());
        $periodo = $servicio->periodoAbierto();
        $reinscripcion = $alumno ? $servicio->actual($alumno, $periodo) : null;

        return view('modules.solicitudes.reinscripcion', [
            'alumno' => $alumno,
            'periodo' => $periodo,
            'reinscripcion' => $reinscripcion,
            'tramite' => $reinscripcion?->tramite_id ? Tramite::query()->find($reinscripcion->tramite_id) : null,
            'requisitos' => $reinscripcion ? $servicio->requisitos($reinscripcion) : collect(),
            'tipos' => $servicio->tiposDocumento(),
            'documentos' => $reinscripcion
                ? Documento::query()->where('origen_tipo', 'reinscripcion')->where('origen_id', $reinscripcion->id)->with(['tipo', 'ultimaVerificacion'])->latest('id')->get()
                : collect(),
            'maxKb' => DocumentoService::MAX_KB,
        ]);
    }

    public function store(Request $request, ReinscripcionService $servicio): RedirectResponse
    {
        $tramite = $servicio->solicitar($request->user());

        return redirect()->route('alumno.reinscripcion.index')
            ->with('status', "Reinscripción solicitada con folio {$tramite->folio}. Ahora sube tus documentos.");
    }

    public function documento(Request $request, ReinscripcionService $servicio, DocumentoService $documentos): RedirectResponse
    {
        $alumno = $servicio->alumnoDe($request->user());
        $reinscripcion = $alumno ? $servicio->actual($alumno, $servicio->periodoAbierto()) : null;
        abort_if($reinscripcion === null || ! in_array($reinscripcion->estado, ['iniciada', 'pendiente_documentos'], true), 403, 'Primero solicita tu reinscripción.');

        $datos = $request->validate([
            'tipo_documento_id' => ['required', 'integer', Rule::in($servicio->tiposDocumento()->pluck('id')->all())],
            'archivo' => ['required', 'file', 'mimetypes:'.implode(',', DocumentoService::MIMES), 'max:'.DocumentoService::MAX_KB],
        ], [
            'tipo_documento_id.in' => 'Elige un documento de la lista.',
            'archivo.mimetypes' => 'Formato no permitido. Usa PDF, JPG o PNG.',
            'archivo.max' => 'El archivo supera el tamaño máximo de 5 MB.',
        ], ['tipo_documento_id' => 'tipo de documento']);

        $tipo = TipoDocumento::query()->findOrFail($datos['tipo_documento_id']);
        $documentos->recibir($request->user()->persona, $tipo, $request->file('archivo'), 'reinscripcion', $reinscripcion->id, $request->user());

        return back()->with('status', "Recibimos tu documento «{$tipo->nombre}». Queda pendiente de revisión.");
    }
}
