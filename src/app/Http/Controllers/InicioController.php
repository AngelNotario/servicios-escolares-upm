<?php

namespace App\Http\Controllers;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Permiso;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Inicio según el tipo de cuenta (docs/sistema/15, §2): cada perfil llega a su pantalla principal.
 * - Administración → Configuración · Docente → Mis grupos · Alumno/aspirante → Mi trayectoria / Mi solicitud
 * - Control escolar → Bandeja de trabajo · Secretaría académica → Validación académica
 */
class InicioController extends Controller
{
    private const ACTIVOS = [EstadoTramite::Recibido, EstadoTramite::EnRevision, EstadoTramite::EsperaInformacion];

    public function __invoke(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->can(Permiso::CatalogosAdministrar->value)) {
            return redirect()->route('admin.panel');
        }
        if ($usuario->can(Permiso::CalificacionesCapturar->value) && ! $usuario->can(Permiso::TramitesVerTodos->value)) {
            return redirect()->route('academico.index');
        }
        if ($usuario->can(Permiso::TramitesVerPropios->value) && ! $usuario->can(Permiso::TramitesVerTodos->value)) {
            return redirect()->route('alumno.panel');
        }
        if (! $usuario->can(Permiso::TramitesVerTodos->value)) {
            return view('inicio', ['titulo' => 'Inicio', 'conteos' => collect(), 'pendientes' => collect(), 'documentosPendientes' => 0]);
        }

        $conteos = DB::table('tramites')->select('estado', DB::raw('count(*) as total'))
            ->whereIn('estado', array_map(fn ($e) => $e->value, self::ACTIVOS))
            ->groupBy('estado')->pluck('total', 'estado');

        $pendientes = DB::table('tramites as t')
            ->join('tipos_tramite as tt', 'tt.id', '=', 't.tipo_tramite_id')
            ->join('users as u', 'u.id', '=', 't.solicitante_id')
            ->whereIn('t.estado', array_map(fn ($e) => $e->value, self::ACTIVOS))
            ->select('t.uuid', 't.folio', 't.estado', 't.created_at', 'tt.nombre as tipo', 'u.name as solicitante')
            ->orderBy('t.created_at')
            ->limit(10)
            ->get();

        return view('inicio', [
            'titulo' => $usuario->can(Permiso::TramitesTomarRevision->value) ? 'Bandeja de trabajo' : 'Validación académica',
            'conteos' => collect(self::ACTIVOS)->map(fn (EstadoTramite $e) => ['estado' => $e, 'total' => (int) ($conteos[$e->value] ?? 0)]),
            'pendientes' => $pendientes,
            'documentosPendientes' => DB::table('documentos')->where('estado', 'pendiente')->count(),
        ]);
    }
}
