<?php

namespace App\Modules\ValidacionAcademica\Http\Controllers;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Permiso;
use App\Core\Exceptions\TransicionInvalidaException;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Http\Controllers\Controller;
use App\Models\Documento;
use App\Models\User;
use App\Modules\Documentos\Services\EmisionDocumentoService;
use App\Modules\Solicitudes\Services\ReinscripcionService;
use App\Modules\ValidacionAcademica\Services\IngresoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Módulo 2 · Bandeja de trámites de Servicios Escolares: lista, detalle y cambios de estado.
 * Todo cambio pasa por TramiteEstadoService (reglas de los 7 estados, permisos y plazos).
 */
class BandejaController extends Controller
{
    private const ACTIVOS = ['recibido', 'en_revision', 'espera_informacion', 'listo_para_entrega'];

    public function index(Request $request): View
    {
        $estado = (string) $request->query('estado', 'activos');
        $tipo = $request->integer('tipo') ?: null;
        $busqueda = trim((string) $request->query('q', ''));
        $vencidos = $request->boolean('vencidos');
        $hoy = now(config('escolares.zona_horaria'))->toDateString();

        $tramites = Tramite::query()
            ->with('tipo')
            ->leftJoin('users as u', 'u.id', '=', 'tramites.solicitante_id')
            ->leftJoin('personas as p', 'p.id', '=', 'u.persona_id')
            ->select('tramites.*', 'u.name as solicitante_nombre', 'p.nombres', 'p.primer_apellido', 'p.segundo_apellido', 'p.curp')
            ->when($estado === 'activos', fn ($q) => $q->whereIn('tramites.estado', self::ACTIVOS))
            ->when(in_array($estado, EstadoTramite::valores(), true), fn ($q) => $q->where('tramites.estado', $estado))
            ->when($tipo, fn ($q) => $q->where('tramites.tipo_tramite_id', $tipo))
            ->when($vencidos, fn ($q) => $q->whereNotNull('tramites.vence_el')->where('tramites.vence_el', '<', $hoy))
            ->when($busqueda !== '', function ($q) use ($busqueda) {
                $q->where(function ($w) use ($busqueda) {
                    $w->where('tramites.folio', 'ilike', "%{$busqueda}%")
                        ->orWhere('p.curp', 'ilike', "%{$busqueda}%")
                        ->orWhere('u.email', 'ilike', "%{$busqueda}%")
                        ->orWhereRaw("concat_ws(' ', p.nombres, p.primer_apellido, p.segundo_apellido) ilike ?", ["%{$busqueda}%"]);
                });
            })
            // Primero lo que vence antes; sin plazo, por antigüedad.
            ->orderByRaw('tramites.vence_el IS NULL, tramites.vence_el')
            ->orderBy('tramites.created_at')
            ->paginate(25)
            ->withQueryString();

        $conteos = DB::table('tramites')->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->pluck('total', 'estado');
        $totalVencidos = DB::table('tramites')->whereIn('estado', self::ACTIVOS)->whereNotNull('vence_el')->where('vence_el', '<', $hoy)->count();

        return view('modules.validacion.index', [
            'tramites' => $tramites,
            'tipos' => TipoTramite::query()->orderBy('nombre')->get(['id', 'nombre']),
            'conteos' => $conteos,
            'totalVencidos' => $totalVencidos,
            'filtros' => ['estado' => $estado, 'tipo' => $tipo, 'q' => $busqueda, 'vencidos' => $vencidos],
        ]);
    }

    public function show(Request $request, Tramite $tramite, IngresoService $ingreso, ReinscripcionService $reinscripciones): View
    {
        $tramite->load(['tipo', 'solicitante.persona', 'historial.usuario']);
        $preregistro = $ingreso->preregistro($tramite);
        $persona = $preregistro->persona ?? $tramite->solicitante->persona;

        $documentos = $persona
            ? Documento::query()->with(['tipo', 'ultimaVerificacion.verificador'])->where('persona_id', $persona->id)->latest()->get()
            : collect();

        $alumno = $persona ? DB::table('alumnos as a')->join('carreras as c', 'c.id', '=', 'a.carrera_id')
            ->where('a.persona_id', $persona->id)
            ->first(['a.id', 'a.matricula', 'a.estatus', 'a.situacion_academica', 'a.cuatrimestre_actual', 'a.inscripcion_condicionada', 'a.certificado_limite', 'c.nombre as carrera']) : null;

        return view('modules.validacion.show', [
            'tramite' => $tramite,
            'preregistro' => $preregistro,
            'persona' => $persona,
            'alumno' => $alumno,
            'documentos' => $documentos,
            'requisitos' => $preregistro ? $ingreso->requisitos($preregistro) : collect(),
            'esMenor' => $preregistro ? $ingreso->esMenor($preregistro) : false,
            'acciones' => $this->acciones($tramite, $request->user()),
            'reinscripcion' => $reinscripcion = ReinscripcionService::esReinscripcion($tramite)
                ? DB::table('reinscripciones as r')->join('periodos as pe', 'pe.id', '=', 'r.periodo_id')->where('r.tramite_id', $tramite->id)->first(['r.*', 'pe.nombre as periodo'])
                : null,
            'requisitosReinscripcion' => $reinscripcion ? $reinscripciones->requisitos($reinscripcion) : collect(),
            'emitidos' => DB::table('documentos_emitidos')->where('tramite_id', $tramite->id)->orderByDesc('id')->get(),
            'puedeEmitir' => $tramite->tipo->clave === 'CONSTANCIA_ESTUDIOS' && $tramite->estado === EstadoTramite::EnRevision
                && $request->user()->can(Permiso::DocumentosEmitir->value) && $request->user()->can(Permiso::TramitesValidar->value),
            'puedeAsignarMatricula' => $preregistro !== null && $alumno === null
                && $tramite->estado === EstadoTramite::EnRevision && $request->user()->can(Permiso::TramitesValidar->value),
        ]);
    }

    public function mover(Request $request, Tramite $tramite, TramiteEstadoService $servicio, IngresoService $ingreso, ReinscripcionService $reinscripciones): RedirectResponse
    {
        $datos = $request->validate([
            'destino' => ['required', Rule::in(EstadoTramite::valores())],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);
        $destino = EstadoTramite::from($datos['destino']);
        $tramite->loadMissing('tipo');

        // La solicitud de ingreso se valida asignando la matrícula (requisitos completos).
        if ($destino === EstadoTramite::ListoParaEntrega && IngresoService::esIngreso($tramite)) {
            return back()->withErrors(['destino' => 'Para validar una solicitud de ingreso asigna la matrícula.']);
        }
        if ($destino === EstadoTramite::ListoParaEntrega && $tramite->tipo->clave === 'CONSTANCIA_ESTUDIOS') {
            return back()->withErrors(['destino' => 'Para validar una constancia, emítela.']);
        }

        try {
            DB::transaction(function () use ($servicio, $ingreso, $reinscripciones, $tramite, $destino, $request, $datos): void {
                $servicio->cambiar($tramite, $destino, $request->user(), $datos['motivo'] ?? null);
                $ingreso->reflejarCierre($tramite, $destino, $request->user(), $datos['motivo'] ?? null);
                $reinscripciones->reflejar($tramite, $destino, $request->user(), $request->ip());
            });
        } catch (TransicionInvalidaException $e) {
            return back()->withInput()->withErrors(['motivo' => $e->getMessage()]);
        }

        return redirect()->route('validacion.show', $tramite)
            ->with('status', "Trámite {$tramite->folio}: {$destino->etiqueta()}.");
    }

    public function matricula(Request $request, Tramite $tramite, IngresoService $ingreso): RedirectResponse
    {
        $datos = $request->validate([
            'matricula' => ['required', 'string', 'max:20'],
            'condicionada' => ['nullable', 'boolean'],
        ]);
        $tramite->loadMissing('tipo');

        $ingreso->aceptar($tramite, $datos['matricula'], (bool) ($datos['condicionada'] ?? false), $request->user(), $request->ip());

        return redirect()->route('validacion.show', $tramite)
            ->with('status', 'Matrícula '.strtoupper(trim($datos['matricula'])).' asignada. El aspirante ya es alumno.');
    }

    public function emitir(Request $request, Tramite $tramite, EmisionDocumentoService $emision): RedirectResponse
    {
        $tramite->loadMissing('tipo');
        $documento = $emision->emitir($tramite, EmisionDocumentoService::CONSTANCIA, $request->user());

        return redirect()->route('validacion.show', $tramite)
            ->with('status', "Constancia emitida. Código de verificación {$documento->codigoVerificacion}; el alumno ya puede descargarla.");
    }

    /**
     * Cambios de estado que este usuario puede hacer desde el estado actual.
     *
     * @return list<array{destino: EstadoTramite, motivo: bool}>
     */
    private function acciones(Tramite $tramite, User $usuario): array
    {
        $acciones = [];
        foreach ($tramite->estado->transicionesPermitidas() as $destino) {
            $permiso = $tramite->estado->permisoPara($destino);
            if ($permiso === null || $permiso === Permiso::TramitesCompletarInformacion || ! $usuario->can($permiso->value)) {
                continue;
            }
            if ($destino === EstadoTramite::ListoParaEntrega && (IngresoService::esIngreso($tramite) || $tramite->tipo->clave === 'CONSTANCIA_ESTUDIOS')) {
                continue;
            }
            $acciones[] = ['destino' => $destino, 'motivo' => $destino->requiereMotivo()];
        }

        return $acciones;
    }
}
