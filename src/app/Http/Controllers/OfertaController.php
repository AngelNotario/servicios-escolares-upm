<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/**
 * Página pública «Oferta y convocatorias»: programas disponibles, convocatoria vigente con sus
 * documentos y condiciones, y formatos/enlaces oficiales. Todo sale de los catálogos de /admin.
 */
class OfertaController extends Controller
{
    public function __invoke(): View
    {
        $hoy = now(config('escolares.zona_horaria'))->toDateString();

        $programas = DB::table('carreras')->where('activa', true)->orderBy('nivel')->orderBy('nombre')->get();
        $modalidades = DB::table('carrera_modalidad as cm')->join('modalidades as m', 'm.id', '=', 'cm.modalidad_id')
            ->whereIn('cm.carrera_id', $programas->pluck('id')->all() ?: [0])
            ->get(['cm.carrera_id', 'm.nombre'])->groupBy('carrera_id');

        $convocatoria = Convocatoria::abierta()
            ?? Convocatoria::query()->activas()->orderByDesc('fecha_fin')->first();
        $documentos = $convocatoria
            ? $convocatoria->tiposDocumento()->where('activo', true)->orderBy('nombre')->get()
            : collect();

        $formatos = DB::table('formatos_enlaces')->where('activo', true)
            ->where(fn ($q) => $q->whereNull('vigente_desde')->orWhereDate('vigente_desde', '<=', $hoy))
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $hoy))
            ->orderBy('orden')->orderBy('nombre')
            ->get()
            ->groupBy(fn ($f) => $f->categoria ?: 'Otros');

        return view('oferta', [
            'programas' => $programas,
            'modalidades' => $modalidades,
            'convocatoria' => $convocatoria?->load('periodo'),
            'abierta' => $convocatoria !== null && Convocatoria::abierta()?->id === $convocatoria->id,
            'documentos' => $documentos,
            'formatos' => $formatos,
        ]);
    }
}
