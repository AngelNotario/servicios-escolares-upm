<?php

namespace App\Modules\Solicitudes\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Preregistro;
use App\Models\TipoDocumento;
use App\Modules\Documentos\Services\DocumentoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Módulo 1 · El aspirante sube los documentos de su solicitud (prototipo: html/documentos.html y html/curp.html).
 * La revisión la hace el personal en el módulo 4 (/documentos).
 */
class DocumentosAlumnoController extends Controller
{
    public function index(Request $request): View
    {
        $preregistro = $this->preregistro($request);

        return view('modules.solicitudes.documentos', [
            'preregistro' => $preregistro,
            'requeridos' => $preregistro ? $this->requeridos($preregistro) : collect(),
            'documentos' => $preregistro
                ? Documento::query()
                    ->where('origen_tipo', 'preregistro')->where('origen_id', $preregistro->id)
                    ->with(['tipo', 'ultimaVerificacion'])->latest('id')->get()
                : collect(),
            'maxKb' => DocumentoService::MAX_KB,
        ]);
    }

    public function store(Request $request, DocumentoService $servicio): RedirectResponse
    {
        $preregistro = $this->preregistro($request);
        abort_if($preregistro === null, 403, 'Primero envía tu solicitud de ingreso.');

        $datos = $request->validate([
            'tipo_documento_id' => ['required', 'integer', Rule::in($this->requeridos($preregistro)->pluck('id')->all())],
            'archivo' => ['required', 'file', 'mimetypes:'.implode(',', DocumentoService::MIMES), 'max:'.DocumentoService::MAX_KB],
        ], [
            'tipo_documento_id.in' => 'Elige un documento de la lista.',
            'archivo.mimetypes' => 'Formato no permitido. Usa PDF, JPG o PNG.',
            'archivo.max' => 'El archivo supera el tamaño máximo de 5 MB.',
        ], ['tipo_documento_id' => 'tipo de documento']);

        $tipo = TipoDocumento::query()->findOrFail($datos['tipo_documento_id']);
        $servicio->recibir($preregistro->persona, $tipo, $request->file('archivo'), 'preregistro', $preregistro->id, $request->user());

        return redirect()->route('alumno.documentos.index')->with('status', "Recibimos tu documento «{$tipo->nombre}». Queda pendiente de revisión.");
    }

    public function archivo(Request $request, Documento $documento): StreamedResponse
    {
        Gate::authorize('view', $documento);

        return Storage::disk(DocumentoService::DISCO)->response($documento->ruta, $documento->tipo->clave.'-'.$documento->uuid.'.'.pathinfo($documento->ruta, PATHINFO_EXTENSION));
    }

    private function preregistro(Request $request): ?Preregistro
    {
        $persona = $request->user()->persona;
        if ($persona === null) {
            return null;
        }

        return Preregistro::query()->where('persona_id', $persona->id)->with(['persona', 'convocatoria'])->latest('id')->first();
    }

    /**
     * Documentos que pide la convocatoria; si la convocatoria no los tiene configurados,
     * todos los tipos activos (la lista oficial se confirma con la convocatoria, P2/P28).
     *
     * @return Collection<int, TipoDocumento>
     */
    private function requeridos(Preregistro $preregistro): Collection
    {
        /** @var Convocatoria $convocatoria */
        $convocatoria = $preregistro->convocatoria;
        $tipos = $convocatoria->tiposDocumento()->where('activo', true)->orderBy('nombre')->get();

        return $tipos->isNotEmpty()
            ? $tipos->unique('id')->values()
            : TipoDocumento::query()->where('activo', true)->orderBy('nombre')->get();
    }
}
