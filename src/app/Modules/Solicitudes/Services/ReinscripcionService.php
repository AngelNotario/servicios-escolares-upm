<?php

namespace App\Modules\Solicitudes\Services;

use App\Core\Enums\EstadoTramite;
use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Models\User;
use App\Modules\Seguridad\Services\BitacoraCambios;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reinscripción (eje 2; normas 19ª–21ª). Documentos tomados del formulario que hoy usa Servicios
 * Escolares ("4° TSU ESCOLARIZADO 26-3"): recibo de caja validado, comprobante de salud, constancia de
 * vigencia de derechos, kárdex, CURP y credencial; los oficios (reingreso, autorización de SAC, cambio
 * de grupo o modalidad) solo cuando aplican. Se valida en la bandeja; al validarla, el alumno pasa al
 * siguiente cuatrimestre (o repite el mismo si así se resolvió su situación).
 */
class ReinscripcionService
{
    public const CLAVE_TIPO = 'REINSCRIPCION';

    public const OBLIGATORIOS = ['RECIBO_CAJA', 'COMPROBANTE_SALUD', 'VIGENCIA_SEGURO', 'KARDEX', 'CURP', 'CREDENCIAL_ESTUDIANTE'];

    public const SEGUN_EL_CASO = ['OFICIO_REINGRESO', 'OFICIO_SAC_REINGRESO', 'OFICIO_CAMBIO_GRUPO'];

    public function __construct(
        private readonly TramiteEstadoService $tramites,
        private readonly BitacoraCambios $bitacora,
    ) {}

    public function alumnoDe(User $usuario): ?object
    {
        return $usuario->persona_id
            ? DB::table('alumnos')->where('persona_id', $usuario->persona_id)->first()
            : null;
    }

    public function periodoAbierto(): ?object
    {
        $hoy = now(config('escolares.zona_horaria'))->toDateString();

        return DB::table('periodos')->whereNotNull('inicio_reinscripcion')->whereNotNull('fin_reinscripcion')
            ->where('inicio_reinscripcion', '<=', $hoy)->where('fin_reinscripcion', '>=', $hoy)
            ->orderBy('fecha_inicio')->first();
    }

    public function actual(object $alumno, ?object $periodo): ?object
    {
        return $periodo ? DB::table('reinscripciones')->where('alumno_id', $alumno->id)->where('periodo_id', $periodo->id)->first() : null;
    }

    /**
     * @return Collection<int, object{id: int, clave: string, nombre: string, obligatorio: bool}&\stdClass>
     */
    public function tiposDocumento(): Collection
    {
        return DB::table('tipos_documento')->whereIn('clave', [...self::OBLIGATORIOS, ...self::SEGUN_EL_CASO])->where('activo', true)
            ->get(['id', 'clave', 'nombre'])
            ->map(fn (object $t): object => (object) [
                'id' => (int) $t->id, 'clave' => (string) $t->clave, 'nombre' => (string) $t->nombre,
                'obligatorio' => in_array($t->clave, self::OBLIGATORIOS, true),
            ])
            ->sortBy(fn ($t) => [! $t->obligatorio, $t->nombre])->values();
    }

    public function solicitar(User $usuario): Tramite
    {
        $alumno = $this->alumnoDe($usuario);
        if ($alumno === null) {
            throw ValidationException::withMessages(['reinscripcion' => 'La reinscripción es para alumnos con matrícula.']);
        }
        if ($alumno->estatus !== 'activo') {
            throw ValidationException::withMessages(['reinscripcion' => 'Tu estatus ('.str_replace('_', ' ', $alumno->estatus).') no permite reinscribirte. Acude a Servicios Escolares.']);
        }
        if ($alumno->situacion_academica === 'reprobacion_acumulada') {
            throw ValidationException::withMessages(['reinscripcion' => 'Adeudas 4 o más asignaturas: antes de reinscribirte, Servicios Escolares debe registrar si repites el cuatrimestre o causas baja.']);
        }
        $periodo = $this->periodoAbierto();
        if ($periodo === null) {
            throw ValidationException::withMessages(['reinscripcion' => 'No hay un periodo de reinscripción abierto.']);
        }
        if ($this->actual($alumno, $periodo) !== null) {
            throw ValidationException::withMessages(['reinscripcion' => 'Ya solicitaste tu reinscripción para este periodo.']);
        }
        $tipo = TipoTramite::query()->where('clave', self::CLAVE_TIPO)->where('activo', true)->first();
        if ($tipo === null) {
            throw ValidationException::withMessages(['reinscripcion' => 'La reinscripción en línea no está disponible.']);
        }

        $cuatrimestre = $alumno->situacion_academica === 'repite_cuatrimestre'
            ? (int) $alumno->cuatrimestre_actual
            : (int) $alumno->cuatrimestre_actual + 1;

        return DB::transaction(function () use ($usuario, $alumno, $periodo, $tipo, $cuatrimestre): Tramite {
            $tramite = $this->tramites->iniciar($tipo, $usuario, ['matricula' => $alumno->matricula, 'cuatrimestre' => $cuatrimestre], $periodo->clave);
            DB::table('reinscripciones')->insert([
                'alumno_id' => $alumno->id, 'periodo_id' => $periodo->id, 'tramite_id' => $tramite->id, 'cuatrimestre' => $cuatrimestre,
                'estado' => 'pendiente_documentos', 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $tramite;
        });
    }

    /**
     * Documentos de la reinscripción con su estado más reciente.
     *
     * @return Collection<int, array{clave: string, nombre: string, obligatorio: bool, estado: string}>
     */
    public function requisitos(object $reinscripcion): Collection
    {
        $alumno = DB::table('alumnos')->where('id', $reinscripcion->alumno_id)->first();

        return $this->tiposDocumento()->map(function (object $tipo) use ($reinscripcion, $alumno): array {
            $estado = DB::table('documentos')->where('persona_id', $alumno->persona_id)->where('tipo_documento_id', $tipo->id)
                ->where('origen_tipo', 'reinscripcion')->where('origen_id', $reinscripcion->id)
                ->orderByRaw("CASE estado WHEN 'valido' THEN 0 WHEN 'pendiente' THEN 1 ELSE 2 END")->orderByDesc('id')->value('estado');

            return ['clave' => $tipo->clave, 'nombre' => $tipo->nombre, 'obligatorio' => $tipo->obligatorio, 'estado' => is_string($estado) ? $estado : 'falta'];
        });
    }

    public static function esReinscripcion(Tramite $tramite): bool
    {
        return $tramite->tipo?->clave === self::CLAVE_TIPO;
    }

    /**
     * Acompaña los cambios de estado del trámite: al validarlo se completa la reinscripción.
     */
    public function reflejar(Tramite $tramite, EstadoTramite $destino, User $por, ?string $ip): void
    {
        if (! self::esReinscripcion($tramite)) {
            return;
        }
        $reinscripcion = DB::table('reinscripciones')->where('tramite_id', $tramite->id)->lockForUpdate()->first();
        if ($reinscripcion === null) {
            return;
        }

        if ($destino === EstadoTramite::ListoParaEntrega) {
            $faltan = $this->requisitos($reinscripcion)->filter(fn ($r) => $r['obligatorio'] && $r['estado'] !== 'valido');
            if ($faltan->isNotEmpty()) {
                throw ValidationException::withMessages(['destino' => 'Faltan documentos validados: '.$faltan->pluck('nombre')->implode(', ').'.']);
            }
            $alumno = DB::table('alumnos')->where('id', $reinscripcion->alumno_id)->lockForUpdate()->first();
            DB::table('reinscripciones')->where('id', $reinscripcion->id)->update(['estado' => 'completa', 'completada_at' => now(), 'updated_at' => now()]);
            DB::table('alumnos')->where('id', $alumno->id)->update(['cuatrimestre_actual' => $reinscripcion->cuatrimestre, 'updated_at' => now()]);
            $this->bitacora->registrar('alumnos', (int) $alumno->id, 'actualizar', [
                'cuatrimestre_actual' => ['anterior' => $alumno->cuatrimestre_actual, 'nuevo' => $reinscripcion->cuatrimestre],
            ], $por, $ip, "Reinscripción validada (folio {$tramite->folio})");
        } elseif (in_array($destino, [EstadoTramite::Rechazado, EstadoTramite::Cancelado], true)) {
            DB::table('reinscripciones')->where('id', $reinscripcion->id)->update(['estado' => 'cancelada', 'updated_at' => now()]);
        }
    }
}
