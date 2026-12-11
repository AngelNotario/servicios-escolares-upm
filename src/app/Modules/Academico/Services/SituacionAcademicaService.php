<?php

namespace App\Modules\Academico\Services;

use App\Models\User;
use App\Modules\Seguridad\Services\BitacoraCambios;
use Illuminate\Support\Facades\DB;

/**
 * Recalcula créditos, reprobadas y situación académica de un alumno (doc 13 §3 y §4).
 *
 * Reglas (provisionales hasta P10/P30, umbrales en parametros_academicos):
 * - Créditos: suma de los créditos de materias acreditadas o regularizadas.
 * - Reprobadas acumuladas: materias en «reprobada definitiva» (una no acreditada aún puede regularizarse).
 * - Situación: reprobación acumulada si llega a `max_reprobadas_acumuladas`; en riesgo si llega a
 *   `umbral_riesgo_reprobadas` (si está definido); irregular si tiene materias pendientes; si no, regular.
 *   «Repite cuatrimestre» es una resolución manual de Servicios Escolares y no se sobrescribe.
 * - Alertas (doc 13 §5): al llegar al umbral de riesgo o al máximo se abre una alerta, una sola por alumno.
 */
class SituacionAcademicaService
{
    private const PENDIENTES = ['no_acreditada', 'extraordinario', 'reprobada_definitiva'];

    public function __construct(
        private readonly ParametrosAcademicos $parametros,
        private readonly BitacoraCambios $bitacora,
    ) {}

    /**
     * @return array{creditos: float, reprobadas: int, situacion: string}
     */
    public function recalcular(int $alumnoId, ?User $por = null, ?string $ip = null, bool $registrarEnBitacora = true): array
    {
        return DB::transaction(function () use ($alumnoId, $por, $ip, $registrarEnBitacora): array {
            $alumno = DB::table('alumnos')->where('id', $alumnoId)->lockForUpdate()->first();
            if ($alumno === null) {
                throw new \InvalidArgumentException("No existe el alumno {$alumnoId}.");
            }

            $inscripciones = DB::table('inscripciones_materia as i')
                ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
                ->join('materias as m', 'm.id', '=', 'g.materia_id')
                ->where('i.alumno_id', $alumnoId);

            $creditos = (float) (clone $inscripciones)->whereIn('i.estado', ['acreditada', 'regularizada'])->sum('m.creditos');
            // Servicios Escolares (11/12/2026): el alumno no es promovido cuando DEBE 4 asignaturas
            // acumuladas; se cuentan todas las que adeuda (no acreditadas, en extraordinario o reprobadas).
            $pendientes = (clone $inscripciones)->whereIn('i.estado', self::PENDIENTES)->count();
            $reprobadas = $pendientes;

            $maximo = $this->parametros->entero('max_reprobadas_acumuladas');
            $umbral = $this->parametros->entero('umbral_riesgo_reprobadas');

            $situacion = match (true) {
                $alumno->situacion_academica === 'repite_cuatrimestre' => 'repite_cuatrimestre',
                $maximo !== null && $reprobadas >= $maximo => 'reprobacion_acumulada',
                $umbral !== null && $reprobadas >= $umbral => 'en_riesgo',
                $pendientes > 0 => 'irregular',
                default => 'regular',
            };

            $nuevos = ['creditos_acumulados' => $creditos, 'reprobadas_acumuladas' => $reprobadas, 'situacion_academica' => $situacion];
            $anteriores = [
                'creditos_acumulados' => (float) $alumno->creditos_acumulados,
                'reprobadas_acumuladas' => (int) $alumno->reprobadas_acumuladas,
                'situacion_academica' => $alumno->situacion_academica,
            ];

            if ($nuevos != $anteriores) {
                DB::table('alumnos')->where('id', $alumnoId)->update($nuevos + ['updated_at' => now()]);
            }

            if ($nuevos != $anteriores && $registrarEnBitacora) {
                $diferencias = [];
                foreach ($nuevos as $campo => $valor) {
                    if ($anteriores[$campo] != $valor) {
                        $diferencias[$campo] = ['anterior' => $anteriores[$campo], 'nuevo' => $valor];
                    }
                }
                $this->bitacora->registrar('alumnos', $alumnoId, 'actualizar', $diferencias, $por, $ip, 'Recálculo de situación académica');
            }

            $this->alertas($alumno, $situacion, $reprobadas);

            return ['creditos' => $creditos, 'reprobadas' => $reprobadas, 'situacion' => $situacion];
        });
    }

    private function alertas(object $alumno, string $situacion, int $reprobadas): void
    {
        $alertas = [
            'reprobacion_acumulada' => ['critica', "El alumno {$alumno->matricula} llegó a {$reprobadas} materias reprobadas acumuladas; requiere resolución de Servicios Escolares."],
            'en_riesgo' => ['aviso', "El alumno {$alumno->matricula} acumula {$reprobadas} materias reprobadas (umbral de riesgo)."],
        ];
        if (! isset($alertas[$situacion])) {
            return;
        }

        [$severidad, $mensaje] = $alertas[$situacion];
        $tipo = $situacion === 'en_riesgo' ? 'riesgo_academico' : 'reprobacion_acumulada';

        DB::table('alertas')->insertOrIgnore([
            'tipo' => $tipo,
            'severidad' => $severidad,
            'alumno_id' => $alumno->id,
            'persona_id' => $alumno->persona_id,
            'mensaje' => $mensaje,
            'estado' => 'abierta',
            'clave_unica' => "{$tipo}:alumno:{$alumno->id}",
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
