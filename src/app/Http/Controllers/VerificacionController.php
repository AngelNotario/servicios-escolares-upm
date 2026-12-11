<?php

namespace App\Http\Controllers;

use App\Modules\Documentos\Services\EmisionDocumentoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Verificación pública de documentos emitidos (código QR, código escrito o el PDF mismo).
 * Muestra lo mínimo para confirmar autenticidad, sin datos personales completos.
 */
class VerificacionController extends Controller
{
    public function formulario(): View
    {
        return view('verificar', ['documento' => null, 'buscado' => false]);
    }

    public function buscar(Request $request): RedirectResponse
    {
        $codigo = trim((string) $request->validate(['codigo' => ['required', 'string', 'max:60']])['codigo']);

        return redirect()->route('verificar.mostrar', $codigo);
    }

    public function mostrar(string $codigo, EmisionDocumentoService $emision): View
    {
        $documento = $emision->verificarPorCodigo($codigo);

        return view('verificar', ['documento' => $documento, 'titular' => $documento ? $this->titular($documento->folioTramite) : null, 'buscado' => true]);
    }

    public function archivo(Request $request, EmisionDocumentoService $emision): View
    {
        $request->validate(['archivo' => ['required', 'file', 'mimetypes:application/pdf', 'max:5120']], [
            'archivo.mimetypes' => 'Sube el PDF tal como lo recibiste.',
        ]);
        $documento = $emision->verificarPorArchivo($request->file('archivo')->getRealPath());

        return view('verificar', ['documento' => $documento, 'titular' => $documento ? $this->titular($documento->folioTramite) : null, 'buscado' => true, 'porArchivo' => true]);
    }

    /** Nombre con apellidos abreviados y matrícula: suficiente para cotejar, sin exponer la CURP. */
    private function titular(string $folio): ?string
    {
        $fila = DB::table('tramites as t')->join('users as u', 'u.id', '=', 't.solicitante_id')
            ->join('personas as p', 'p.id', '=', 'u.persona_id')->leftJoin('alumnos as a', 'a.persona_id', '=', 'p.id')
            ->where('t.folio', $folio)->first(['p.nombres', 'p.primer_apellido', 'p.segundo_apellido', 'a.matricula']);
        if ($fila === null) {
            return null;
        }
        $inicial = fn (?string $s) => $s ? mb_substr($s, 0, 1).'.' : '';

        return trim("{$fila->nombres} {$inicial($fila->primer_apellido)} {$inicial($fila->segundo_apellido)}").($fila->matricula ? " · matrícula {$fila->matricula}" : '');
    }
}
