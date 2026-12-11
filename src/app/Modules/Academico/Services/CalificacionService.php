<?php

namespace App\Modules\Academico\Services;

use App\Models\User;
use App\Modules\Seguridad\Services\BitacoraCambios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Captura de calificaciones por el docente (doc 13 §2, portal de docentes).
 * - Solo en grupos del propio docente y con el acta ordinaria abierta.
 * - La escala y la mínima aprobatoria salen de parametros_academicos (P24). Si Servicios
 *   Escolares aún no las confirma, no se puede capturar: no se inventa la regla.
 * - Cada captura queda en la bitácora de cambios y recalcula la situación del alumno.
 * Basado en el portal docente del demo v4 del equipo, sin sus restricciones de demostración.
 */
class CalificacionService
{
    private const CAPTURABLES = ['inscrita', 'en_curso', 'acreditada', 'no_acreditada'];

    public function __construct(
        private readonly ParametrosAcademicos $parametros,
        private readonly SituacionAcademicaService $situacion,
        private readonly BitacoraCambios $bitacora,
    ) {}

    /**
     * @return array{estado: string, situacion: string}
     */
    public function capturar(int $inscripcionId, float $calificacion, User $docente, ?string $ip): array
    {
        $minima = $this->validarValor($calificacion);

        return DB::transaction(function () use ($inscripcionId, $calificacion, $minima, $docente, $ip): array {
            $inscripcion = DB::table('inscripciones_materia')->where('id', $inscripcionId)->lockForUpdate()->first();
            if ($inscripcion === null) {
                abort(404);
            }

            $grupo = DB::table('grupos')->where('id', $inscripcion->grupo_id)->first();
            if ($grupo === null || (int) $grupo->docente_id !== $docente->id) {
                throw new AuthorizationException('Solo el docente del grupo captura sus calificaciones.');
            }

            $acta = DB::table('actas')->where('grupo_id', $grupo->id)->where('tipo', 'ordinaria')->lockForUpdate()->first();
            if ($acta === null || $acta->estado !== 'abierta') {
                throw ValidationException::withMessages(['calificacion' => 'El acta de este grupo está cerrada; una corrección la autoriza Servicios Escolares.']);
            }
            if (! in_array($inscripcion->estado, self::CAPTURABLES, true)) {
                throw ValidationException::withMessages(['calificacion' => 'Esta materia ya no admite calificación ordinaria ('.str_replace('_', ' ', $inscripcion->estado).').']);
            }

            $estado = $calificacion >= $minima ? 'acreditada' : 'no_acreditada';
            $ahora = now();

            $clave = ['acta_id' => $acta->id, 'inscripcion_materia_id' => $inscripcionId];
            $valores = ['calificacion' => $calificacion, 'no_presento' => false, 'capturada_por' => $docente->id, 'capturada_ip' => $ip, 'updated_at' => $ahora];
            DB::table('calificaciones')->where($clave)->exists()
                ? DB::table('calificaciones')->where($clave)->update($valores)
                : DB::table('calificaciones')->insert($clave + $valores + ['created_at' => $ahora]);
            DB::table('inscripciones_materia')->where('id', $inscripcionId)
                ->update(['calificacion_final' => $calificacion, 'estado' => $estado, 'updated_at' => $ahora]);

            $this->bitacora->registrar('inscripciones_materia', $inscripcionId, 'actualizar', [
                'calificacion_final' => ['anterior' => $inscripcion->calificacion_final, 'nuevo' => $calificacion],
                'estado' => ['anterior' => $inscripcion->estado, 'nuevo' => $estado],
            ], $docente, $ip, 'Captura de calificación ordinaria');

            $resultado = $this->situacion->recalcular((int) $inscripcion->alumno_id, $docente, $ip);

            return ['estado' => $estado, 'situacion' => $resultado['situacion']];
        });
    }

    /**
     * Reglas del valor (normas 25ª; Servicios Escolares 11/12/2026): escala oficial confirmada, de 0 a la
     * máxima, un decimal sin redondear y nada entre 0 y la mínima (lo que no acredita se registra 0).
     * Devuelve la mínima aprobatoria para decidir acreditada / no acreditada.
     */
    public function validarValor(float $calificacion): float
    {
        $maxima = $this->parametros->numero('escala_calificacion_maxima');
        $minima = $this->parametros->numero('calificacion_minima_aprobatoria');
        if ($maxima === null || $minima === null) {
            throw ValidationException::withMessages([
                'calificacion' => 'Servicios Escolares aún no confirma la escala de calificación; la captura está deshabilitada.',
            ]);
        }
        if ($calificacion < 0 || $calificacion > $maxima) {
            throw ValidationException::withMessages(['calificacion' => "La calificación debe estar entre 0 y {$this->formato($maxima)}."]);
        }
        if (round($calificacion * 10) !== $calificacion * 10) {
            throw ValidationException::withMessages(['calificacion' => 'La calificación lleva a lo más un decimal, sin redondear (por ejemplo 8.5).']);
        }
        if ($calificacion > 0 && $calificacion < $minima) {
            throw ValidationException::withMessages(['calificacion' => "Una calificación menor a {$this->formato($minima)} se registra como 0 (no acreditada)."]);
        }

        return $minima;
    }

    private function formato(float $numero): string
    {
        return rtrim(rtrim(number_format($numero, 2, '.', ''), '0'), '.');
    }
}
