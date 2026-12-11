<?php

namespace App\Modules\Documentos\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Documento;
use App\Modules\Documentos\Services\DocumentoService;
use App\Modules\Documentos\Services\EmisionDocumentoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Módulo 4 · Revisión de documentos entregados por aspirantes (lado del personal del prototipo html/documentos.html).
 * La emisión de documentos con código y SHA-256 llega en el Sprint 7 (ADR-002).
 */
class DocumentosController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado', 'pendiente');
        $estado = array_key_exists((string) $estado, Documento::ESTADOS) || $estado === 'todos' ? (string) $estado : 'pendiente';
        $busqueda = trim((string) $request->query('q', ''));

        $documentos = Documento::query()
            ->with(['persona', 'tipo', 'ultimaVerificacion.verificador'])
            ->when($estado !== 'todos', fn ($q) => $q->where('estado', $estado))
            ->when($busqueda !== '', function ($q) use ($busqueda) {
                $q->whereHas('persona', function ($p) use ($busqueda) {
                    $p->where('curp', 'ilike', "%{$busqueda}%")
                        ->orWhereRaw("concat_ws(' ', nombres, primer_apellido, segundo_apellido) ilike ?", ["%{$busqueda}%"]);
                });
            })
            ->orderBy($estado === 'pendiente' ? 'id' : 'updated_at', $estado === 'pendiente' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('modules.documentos.index', [
            'documentos' => $documentos,
            'estado' => $estado,
            'busqueda' => $busqueda,
            'conteo' => Documento::query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado'),
        ]);
    }

    public function archivo(Documento $documento): StreamedResponse
    {
        Gate::authorize('view', $documento);

        return Storage::disk(DocumentoService::DISCO)->response($documento->ruta);
    }

    public function verificar(Request $request, Documento $documento, DocumentoService $servicio): RedirectResponse
    {
        Gate::authorize('verificar', $documento);

        $datos = $request->validate([
            'resultado' => ['required', Rule::in(['valido', 'rechazado'])],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $servicio->verificar($documento, $datos['resultado'], $datos['observacion'] ?? null, $request->user());

        $documento->loadMissing('tipo');
        $mensaje = $datos['resultado'] === 'valido' ? 'validado' : 'marcado con observaciones';

        return back()->with('status', "Documento «{$documento->tipo->nombre}» {$mensaje}.");
    }

    public function emitidos(Request $request): View
    {
        $emitidos = DB::table('documentos_emitidos as d')
            ->join('tramites as t', 't.id', '=', 'd.tramite_id')
            ->join('users as e', 'e.id', '=', 'd.emitido_por')
            ->leftJoin('users as s', 's.id', '=', 't.solicitante_id')
            ->select('d.*', 't.folio', 't.uuid as tramite_uuid', 'e.name as emisor', 's.name as solicitante')
            ->orderByDesc('d.emitido_at')
            ->paginate(25);

        return view('modules.documentos.emitidos', compact('emitidos'));
    }

    public function revocar(Request $request, string $codigo, EmisionDocumentoService $emision): RedirectResponse
    {
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:500']]);
        $emision->revocar($codigo, $datos['motivo'], $request->user());

        return back()->with('status', 'Documento revocado: la verificación pública ya lo muestra como no válido.');
    }
}
