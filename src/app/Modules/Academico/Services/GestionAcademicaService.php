<?php

namespace App\Modules\Academico\Services;

use App\Core\Enums\Permiso;
use App\Models\User;
use App\Modules\Seguridad\Services\BitacoraCambios;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Procesos de calificaciones que confirmó Servicios Escolares (11/12/2026, doc 16):
 *
 * - Cierre de acta: lo hace Servicios Escolares cuando todo el grupo tiene calificación.
 * - Corrección después del cierre: la SOLICITA el docente a Servicios Escolares, requiere el VISTO
 *   BUENO de la Secretaría Académica y la EJECUTA Servicios Escolares.
 * - No promovido (debe 4 asignaturas acumuladas): dos opciones, baja o repetir el cuatrimestre;
 *   Servicios Escolares registra la decisión.
 */
class GestionAcademicaService
{
    public function __construct(
        private readonly CalificacionService $calificaciones,
        private readonly SituacionAcademicaService $situacion,
        private readonly BitacoraCambios $bitacora,
    ) {}

    public function cerrarActa(int $actaId, User $por, ?string $ip): void
    {
        $this->exigir($por, Permiso::ActasCerrar, 'cerrar actas');

        DB::transaction(function () use ($actaId, $por, $ip): void {
            $acta = DB::table('actas')->where('id', $actaId)->lockForUpdate()->first();
            if ($acta === null) {
                abort(404);
            }
            if ($acta->estado === 'cerrada') {
                throw ValidationException::withMessages(['acta' => 'El acta ya está cerrada.']);
            }
            $sinCalificacion = DB::table('inscripciones_materia')->where('grupo_id', $acta->grupo_id)
                ->whereNotIn('estado', ['baja'])->whereNull('calificacion_final')->count();
            if ($sinCalificacion > 0) {
                throw ValidationException::withMessages(['acta' => "No se puede cerrar: {$sinCalificacion} alumno(s) sin calificación."]);
            }

            DB::table('actas')->where('id', $actaId)->update(['estado' => 'cerrada', 'cerrada_por' => $por->id, 'cerrada_at' => now(), 'updated_at' => now()]);
            $this->bitacora->registrar('actas', $actaId, 'actualizar', ['estado' => ['anterior' => 'abierta', 'nuevo' => 'cerrada']], $por, $ip, 'Cierre de acta');
        });
    }

    public function solicitarCorreccion(int $inscripcionId, float $valorNuevo, string $motivo, User $docente, ?string $ip): int
    {
        $this->exigir($docente, Permiso::CorreccionesSolicitar, 'solicitar correcciones');
        $this->calificaciones->validarValor($valorNuevo);
        $motivo = $this->motivo($motivo);

        return DB::transaction(function () use ($inscripcionId, $valorNuevo, $motivo, $docente, $ip): int {
            $fila = DB::table('calificaciones as c')
                ->join('actas as a', 'a.id', '=', 'c.acta_id')
                ->join('grupos as g', 'g.id', '=', 'a.grupo_id')
                ->where('c.inscripcion_materia_id', $inscripcionId)->where('a.tipo', 'ordinaria')
                ->lockForUpdate()
                ->first(['c.id', 'c.calificacion', 'a.estado as acta', 'g.docente_id']);
            if ($fila === null) {
                throw ValidationException::withMessages(['calificacion' => 'Esta materia no tiene calificación registrada.']);
            }
            if ((int) $fila->docente_id !== $docente->id) {
                throw new AuthorizationException('Solo el docente del grupo solicita la corrección.');
            }
            if ($fila->acta !== 'cerrada') {
                throw ValidationException::withMessages(['calificacion' => 'Con el acta abierta la calificación se cambia directamente.']);
            }
            if ((float) $fila->calificacion === $valorNuevo) {
                throw ValidationException::withMessages(['calificacion' => 'La calificación nueva es igual a la registrada.']);
            }
            if (DB::table('correcciones_calificacion')->where('calificacion_id', $fila->id)->whereIn('estado', ['solicitada', 'autorizada'])->exists()) {
                throw ValidationException::withMessages(['calificacion' => 'Ya hay una corrección en trámite para esta calificación.']);
            }

            $id = DB::table('correcciones_calificacion')->insertGetId([
                'calificacion_id' => $fila->id, 'valor_anterior' => $fila->calificacion, 'valor_nuevo' => $valorNuevo,
                'motivo' => $motivo, 'estado' => 'solicitada', 'solicitada_por' => $docente->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->bitacora->registrar('correcciones_calificacion', $id, 'crear', [
                'valor_anterior' => ['anterior' => null, 'nuevo' => $fila->calificacion],
                'valor_nuevo' => ['anterior' => null, 'nuevo' => $valorNuevo],
            ], $docente, $ip, $motivo);

            return $id;
        });
    }

    public function resolverCorreccion(int $id, bool $autoriza, ?string $motivo, User $secretaria, ?string $ip): void
    {
        $this->exigir($secretaria, Permiso::CorreccionesAutorizar, 'autorizar correcciones');
        $motivo = $autoriza ? (trim((string) $motivo) ?: null) : $this->motivo((string) $motivo);

        DB::transaction(function () use ($id, $autoriza, $motivo, $secretaria, $ip): void {
            $correccion = $this->correccion($id, 'solicitada');
            $estado = $autoriza ? 'autorizada' : 'rechazada';
            DB::table('correcciones_calificacion')->where('id', $id)->update([
                'estado' => $estado, 'autorizada_por' => $secretaria->id, 'resuelta_at' => now(),
                'motivo_resolucion' => $motivo, 'updated_at' => now(),
            ]);
            $this->bitacora->registrar('correcciones_calificacion', $id, 'actualizar', ['estado' => ['anterior' => $correccion->estado, 'nuevo' => $estado]], $secretaria, $ip, $motivo ?? 'Visto bueno de Secretaría Académica');
        });
    }

    public function aplicarCorreccion(int $id, User $por, ?string $ip): void
    {
        $this->exigir($por, Permiso::CorreccionesAplicar, 'aplicar correcciones');

        DB::transaction(function () use ($id, $por, $ip): void {
            $correccion = $this->correccion($id, 'autorizada');
            $calificacion = DB::table('calificaciones')->where('id', $correccion->calificacion_id)->lockForUpdate()->first();
            $inscripcion = DB::table('inscripciones_materia')->where('id', $calificacion->inscripcion_materia_id)->lockForUpdate()->first();

            $valor = (float) $correccion->valor_nuevo;
            $minima = $this->calificaciones->validarValor($valor);
            $estado = $valor >= $minima ? 'acreditada' : 'no_acreditada';

            DB::table('calificaciones')->where('id', $calificacion->id)->update(['calificacion' => $valor, 'updated_at' => now()]);
            DB::table('inscripciones_materia')->where('id', $inscripcion->id)->update(['calificacion_final' => $valor, 'estado' => $estado, 'updated_at' => now()]);
            DB::table('correcciones_calificacion')->where('id', $id)->update(['estado' => 'aplicada', 'aplicada_por' => $por->id, 'aplicada_at' => now(), 'updated_at' => now()]);

            $this->bitacora->registrar('inscripciones_materia', (int) $inscripcion->id, 'actualizar', [
                'calificacion_final' => ['anterior' => $inscripcion->calificacion_final, 'nuevo' => $valor],
                'estado' => ['anterior' => $inscripcion->estado, 'nuevo' => $estado],
            ], $por, $ip, "Corrección de calificación #{$id} autorizada por Secretaría Académica");

            $this->situacion->recalcular((int) $inscripcion->alumno_id, $por, $ip);
        });
    }

    /**
     * @param  'baja'|'repetir_cuatrimestre'  $resolucion
     */
    public function resolverSituacion(int $alumnoId, string $resolucion, string $motivo, User $por, ?string $ip): void
    {
        $this->exigir($por, Permiso::SituacionResolver, 'resolver la situación académica');
        if (! in_array($resolucion, ['baja', 'repetir_cuatrimestre'], true)) {
            throw ValidationException::withMessages(['resolucion' => 'Elige baja o repetir el cuatrimestre.']);
        }
        $motivo = $this->motivo($motivo);

        DB::transaction(function () use ($alumnoId, $resolucion, $motivo, $por, $ip): void {
            $alumno = DB::table('alumnos')->where('id', $alumnoId)->lockForUpdate()->first();
            if ($alumno === null) {
                abort(404);
            }
            if ($alumno->situacion_academica !== 'reprobacion_acumulada' || $alumno->estatus !== 'activo') {
                throw ValidationException::withMessages(['resolucion' => 'El alumno no tiene una reprobación acumulada por resolver.']);
            }

            $ahora = now();
            $periodo = DB::table('inscripciones_materia as i')->join('grupos as g', 'g.id', '=', 'i.grupo_id')
                ->where('i.alumno_id', $alumnoId)->orderByDesc('g.periodo_id')->value('g.periodo_id') ?? $alumno->periodo_ingreso_id;

            $caso = DB::table('casos_academicos')->where('alumno_id', $alumnoId)->where('tipo', 'reprobacion_acumulada')
                ->where('estado', '<>', 'resuelto')->first();
            $valoresCaso = ['estado' => 'resuelto', 'resolucion' => $resolucion, 'condiciones' => $motivo, 'resuelto_por' => $por->id, 'resuelto_at' => $ahora, 'updated_at' => $ahora];
            $caso
                ? DB::table('casos_academicos')->where('id', $caso->id)->update($valoresCaso)
                : DB::table('casos_academicos')->insert($valoresCaso + [
                    'alumno_id' => $alumnoId, 'periodo_id' => $periodo, 'tipo' => 'reprobacion_acumulada',
                    'origen' => 'manual', 'abierto_por' => $por->id, 'created_at' => $ahora,
                ]);

            $cambios = $resolucion === 'baja'
                ? ['estatus' => ['anterior' => $alumno->estatus, 'nuevo' => 'baja_definitiva']]
                : ['situacion_academica' => ['anterior' => $alumno->situacion_academica, 'nuevo' => 'repite_cuatrimestre']];
            DB::table('alumnos')->where('id', $alumnoId)->update(array_map(fn ($c) => $c['nuevo'], $cambios) + ['updated_at' => $ahora]);

            if ($resolucion === 'repetir_cuatrimestre') {
                DB::table('situacion_academica_historial')->insert([
                    'alumno_id' => $alumnoId, 'periodo_id' => $periodo, 'situacion_anterior' => $alumno->situacion_academica,
                    'situacion_nueva' => 'repite_cuatrimestre', 'origen' => 'manual', 'usuario_id' => $por->id, 'motivo' => $motivo, 'created_at' => $ahora,
                ]);
            }

            DB::table('alertas')->where('alumno_id', $alumnoId)->where('tipo', 'reprobacion_acumulada')->where('estado', 'abierta')
                ->update(['estado' => 'atendida', 'atendida_por' => $por->id, 'atendida_at' => $ahora, 'updated_at' => $ahora]);

            $this->bitacora->registrar('alumnos', $alumnoId, 'actualizar', $cambios, $por, $ip,
                ($resolucion === 'baja' ? 'Baja por reprobación acumulada: ' : 'Repite cuatrimestre por reprobación acumulada: ').$motivo);
        });
    }

    private function correccion(int $id, string $estadoEsperado): object
    {
        $correccion = DB::table('correcciones_calificacion')->where('id', $id)->lockForUpdate()->first();
        if ($correccion === null) {
            abort(404);
        }
        if ($correccion->estado !== $estadoEsperado) {
            throw ValidationException::withMessages(['correccion' => 'La corrección ya no está '.($estadoEsperado === 'solicitada' ? 'pendiente de visto bueno' : 'autorizada').'.']);
        }

        return $correccion;
    }

    private function motivo(string $motivo): string
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => 'Escribe el motivo.']);
        }

        return mb_substr($motivo, 0, 1000);
    }

    private function exigir(User $usuario, Permiso $permiso, string $accion): void
    {
        if (! $usuario->can($permiso->value)) {
            throw new AuthorizationException("No tienes permiso para {$accion}.");
        }
    }
}
