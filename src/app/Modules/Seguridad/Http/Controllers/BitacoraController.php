<?php

namespace App\Modules\Seguridad\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Consulta de la bitácora de cambios (doc 14). Quién la consulta: provisional, solo administrador (P35).
 */
class BitacoraController extends Controller
{
    public function index(Request $request): View
    {
        $entidad = trim((string) $request->query('entidad', ''));

        $registros = DB::table('bitacora_cambios as b')
            ->leftJoin('users as u', 'u.id', '=', 'b.usuario_id')
            ->when($entidad !== '', fn ($q) => $q->where('b.entidad', $entidad))
            ->select('b.id', 'b.created_at', 'b.entidad', 'b.entidad_id', 'b.operacion', 'b.cambios', 'b.motivo', 'b.ip', 'u.name as usuario', 'u.email')
            ->orderByDesc('b.created_at')
            ->orderByDesc('b.id')
            ->paginate(25)
            ->withQueryString();

        return view('modules.seguridad.bitacora', [
            'registros' => $registros,
            'entidad' => $entidad,
            'entidades' => DB::table('bitacora_cambios')->distinct()->orderBy('entidad')->pluck('entidad'),
        ]);
    }
}
