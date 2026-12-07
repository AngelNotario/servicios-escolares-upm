<?php

namespace App\Modules\Administracion\Services;

use App\Models\User;
use App\Modules\Administracion\Catalogos;
use App\Modules\Seguridad\Services\BitacoraCambios;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Alta y edición genérica de catálogos (definidos en Catalogos). Cada cambio queda en la
 * bitácora de cambios con los valores anterior y nuevo, en la misma transacción (doc 14).
 * No hay borrado: un registro deja de usarse marcándolo como inactivo (las FK son RESTRICT).
 */
class CatalogoService
{
    /** Columnas con clave única por tabla (para ignorar el propio registro al editar). */
    private const UNICAS = ['carreras' => 'clave', 'modalidades' => 'clave', 'periodos' => 'clave', 'tipos_documento' => 'clave', 'formatos_enlaces' => 'clave'];

    public function __construct(private readonly BitacoraCambios $bitacora) {}

    public function paginar(string $slug, string $busqueda = ''): LengthAwarePaginator
    {
        $catalogo = Catalogos::obtener($slug);
        $consulta = DB::table($catalogo['tabla']);

        if ($busqueda !== '') {
            $textos = collect($catalogo['campos'])->whereIn('tipo', ['text', 'textarea'])->pluck('nombre');
            $consulta->where(function ($q) use ($textos, $busqueda) {
                foreach ($textos as $columna) {
                    $q->orWhere($columna, 'ilike', "%{$busqueda}%");
                }
            });
        }
        foreach ($catalogo['orden'] as [$columna, $direccion]) {
            $consulta->orderBy($columna, $direccion);
        }

        return $consulta->paginate(25)->withQueryString();
    }

    /**
     * Opciones de los campos relacion/pivote: [campo => [id => etiqueta]].
     *
     * @return array<string, array<int, string>>
     */
    public function opciones(string $slug): array
    {
        $opciones = [];
        foreach (Catalogos::obtener($slug)['campos'] as $campo) {
            if (in_array($campo['tipo'], ['relacion', 'pivote'], true)) {
                $opciones[$campo['nombre']] = DB::table($campo['tabla'])->orderBy($campo['etiqueta_columna'])
                    ->pluck($campo['etiqueta_columna'], 'id')->all();
            }
        }

        return $opciones;
    }

    /**
     * Ids seleccionados de cada pivote para un conjunto de registros: [campo => [registroId => [ids]]].
     *
     * @param  list<int>  $ids
     * @return array<string, array<int, list<int>>>
     */
    public function seleccionados(string $slug, array $ids): array
    {
        $resultado = [];
        foreach (Catalogos::obtener($slug)['campos'] as $campo) {
            if ($campo['tipo'] !== 'pivote') {
                continue;
            }
            $p = $campo['pivote'];
            $resultado[$campo['nombre']] = DB::table($p['tabla'])->whereIn($p['local'], $ids ?: [0])
                ->get([$p['local'], $p['foranea']])
                ->groupBy($p['local'])
                ->map(fn (Collection $filas) => $filas->pluck($p['foranea'])->map(fn ($v) => (int) $v)->all())
                ->all();
        }

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    public function reglas(string $slug, ?object $registro): array
    {
        $catalogo = Catalogos::obtener($slug);
        $reglas = [];

        foreach ($catalogo['campos'] as $campo) {
            if (! empty($campo['solo_lectura'])) {
                continue;
            }
            $nombre = $campo['nombre'];
            $reglas[$nombre] = match ($campo['tipo']) {
                'bool' => ['nullable', 'boolean'],
                'pivote' => ['nullable', 'array'],
                'select' => array_merge($campo['reglas'] ?? ['nullable'], [Rule::in(array_keys($campo['opciones'] ?? []))]),
                default => $campo['reglas'] ?? ['nullable'],
            };
            if ($campo['tipo'] === 'pivote') {
                $reglas[$nombre.'.*'] = ['integer', Rule::exists($campo['tabla'], 'id')];
            }
        }

        $unica = self::UNICAS[$catalogo['tabla']] ?? null;
        if ($unica !== null && isset($reglas[$unica])) {
            $reglas[$unica][] = Rule::unique($catalogo['tabla'], $unica)->ignore($registro->id ?? null);
        }

        // Parámetros académicos: el valor se valida según su tipo de dato.
        if ($catalogo['tabla'] === 'parametros_academicos' && $registro !== null) {
            $reglas['valor'] = array_merge(['nullable'], match ($registro->tipo) {
                'entero' => ['integer'],
                'decimal' => ['numeric'],
                'booleano' => [Rule::in(['0', '1', 'true', 'false'])],
                'fecha' => ['date'],
                default => ['string', 'max:255'],
            });
        }

        return $reglas;
    }

    /**
     * @param  array<string, mixed>  $datos  Ya validados.
     */
    public function guardar(string $slug, array $datos, ?int $id, User $usuario, ?string $ip): int
    {
        $catalogo = Catalogos::obtener($slug);
        abort_if($id === null && ! $catalogo['crear'], 403);

        return DB::transaction(function () use ($catalogo, $datos, $id, $usuario, $ip): int {
            $tabla = $catalogo['tabla'];
            $anterior = $id !== null ? DB::table($tabla)->where('id', $id)->lockForUpdate()->first() : null;
            abort_if($id !== null && $anterior === null, 404);

            $valores = [];
            $pivotes = [];
            foreach ($catalogo['campos'] as $campo) {
                if (! empty($campo['solo_lectura'])) {
                    continue;
                }
                $nombre = $campo['nombre'];
                if ($campo['tipo'] === 'pivote') {
                    $pivotes[] = [$campo, array_map('intval', $datos[$nombre] ?? [])];

                    continue;
                }
                $valor = $campo['tipo'] === 'bool' ? (bool) ($datos[$nombre] ?? false) : ($datos[$nombre] ?? null);
                $valores[$nombre] = is_string($valor) ? (trim($valor) === '' ? null : trim($valor)) : $valor;
            }

            $ahora = now();
            if ($anterior === null) {
                $id = (int) DB::table($tabla)->insertGetId($valores + ['created_at' => $ahora, 'updated_at' => $ahora]);
            } else {
                DB::table($tabla)->where('id', $id)->update($valores + ['updated_at' => $ahora]);
            }

            $cambios = [];
            foreach ($valores as $columna => $nuevo) {
                $viejo = $anterior?->{$columna};
                if ($anterior === null || (string) $viejo !== (string) (is_bool($nuevo) ? (int) $nuevo : $nuevo)) {
                    $cambios[$columna] = ['anterior' => $viejo, 'nuevo' => $nuevo];
                }
            }

            foreach ($pivotes as [$campo, $ids]) {
                $p = $campo['pivote'];
                $antes = DB::table($p['tabla'])->where($p['local'], $id)->pluck($p['foranea'])->map(fn ($v) => (int) $v)->sort()->values()->all();
                $despues = collect($ids)->unique()->sort()->values()->all();
                if ($antes !== $despues) {
                    DB::table($p['tabla'])->where($p['local'], $id)->whereNotIn($p['foranea'], $despues ?: [0])->delete();
                    foreach (array_diff($despues, $antes) as $nuevoId) {
                        DB::table($p['tabla'])->insert([$p['local'] => $id, $p['foranea'] => $nuevoId] + ($p['extra'] ?? []));
                    }
                    $etiquetas = DB::table($campo['tabla'])->whereIn('id', array_merge($antes, $despues) ?: [0])->pluck($campo['etiqueta_columna'], 'id');
                    $cambios[$campo['nombre']] = [
                        'anterior' => collect($antes)->map(fn ($i) => $etiquetas[$i] ?? $i)->implode(', '),
                        'nuevo' => collect($despues)->map(fn ($i) => $etiquetas[$i] ?? $i)->implode(', '),
                    ];
                }
            }

            if ($cambios !== []) {
                $this->bitacora->registrar($tabla, $id, $anterior === null ? 'crear' : 'actualizar', $cambios, $usuario, $ip, 'Administración de catálogos');
            }

            return $id;
        });
    }
}
