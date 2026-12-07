<?php

namespace App\Modules\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Modules\Administracion\Catalogos;
use App\Modules\Administracion\Services\CatalogoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Configuración (portal de administración): catálogos administrables sin tocar código (ADR-007).
 */
class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoService $servicio) {}

    public function panel(): View
    {
        $resumen = collect(Catalogos::todos())->map(fn (array $c, string $slug) => [
            'slug' => $slug,
            'titulo' => $c['titulo'],
            'descripcion' => $c['descripcion'],
            'total' => DB::table($c['tabla'])->count(),
        ]);

        return view('modules.administracion.panel', [
            'resumen' => $resumen,
            'parametrosPendientes' => DB::table('parametros_academicos')->whereNull('valor')->count(),
            'programasSinModalidad' => DB::table('carreras as c')->where('c.activa', true)
                ->whereNotExists(fn ($q) => $q->from('carrera_modalidad as cm')->whereColumn('cm.carrera_id', 'c.id'))->count(),
            'convocatoriaAbierta' => Convocatoria::abierta(),
        ]);
    }

    public function index(Request $request, string $catalogo): View
    {
        $definicion = Catalogos::obtener($catalogo);
        $busqueda = trim((string) $request->query('q', ''));
        $registros = $this->servicio->paginar($catalogo, $busqueda);

        return view('modules.administracion.index', [
            'slug' => $catalogo,
            'catalogo' => $definicion,
            'registros' => $registros,
            'busqueda' => $busqueda,
            'opciones' => $this->servicio->opciones($catalogo),
            'seleccionados' => $this->servicio->seleccionados($catalogo, collect($registros->items())->pluck('id')->map(fn ($v) => (int) $v)->all()),
        ]);
    }

    public function create(string $catalogo): View
    {
        $definicion = Catalogos::obtener($catalogo);
        abort_unless($definicion['crear'], 403);

        return $this->formulario($catalogo, $definicion, null);
    }

    public function store(Request $request, string $catalogo): RedirectResponse
    {
        $definicion = Catalogos::obtener($catalogo);
        abort_unless($definicion['crear'], 403);

        $datos = $request->validate($this->servicio->reglas($catalogo, null), [], $this->etiquetas($definicion));
        $this->servicio->guardar($catalogo, $datos, null, $request->user(), $request->ip());

        return redirect()->route('admin.catalogos.index', $catalogo)->with('status', ucfirst($definicion['singular']).' registrado.');
    }

    public function edit(string $catalogo, int $id): View
    {
        $definicion = Catalogos::obtener($catalogo);
        $registro = DB::table($definicion['tabla'])->where('id', $id)->first();
        abort_if($registro === null, 404);

        return $this->formulario($catalogo, $definicion, $registro);
    }

    public function update(Request $request, string $catalogo, int $id): RedirectResponse
    {
        $definicion = Catalogos::obtener($catalogo);
        $registro = DB::table($definicion['tabla'])->where('id', $id)->first();
        abort_if($registro === null, 404);

        $datos = $request->validate($this->servicio->reglas($catalogo, $registro), [], $this->etiquetas($definicion));
        $this->servicio->guardar($catalogo, $datos, $id, $request->user(), $request->ip());

        return redirect()->route('admin.catalogos.index', $catalogo)->with('status', ucfirst($definicion['singular']).' actualizado.');
    }

    /**
     * @param  array<string, mixed>  $definicion
     */
    private function formulario(string $slug, array $definicion, ?object $registro): View
    {
        return view('modules.administracion.formulario', [
            'slug' => $slug,
            'catalogo' => $definicion,
            'registro' => $registro,
            'opciones' => $this->servicio->opciones($slug),
            'seleccionados' => $registro ? ($this->servicio->seleccionados($slug, [(int) $registro->id])) : [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $definicion
     * @return array<string, string>
     */
    private function etiquetas(array $definicion): array
    {
        return collect($definicion['campos'])->mapWithKeys(fn ($c) => [$c['nombre'] => mb_strtolower($c['etiqueta'])])->all();
    }
}
