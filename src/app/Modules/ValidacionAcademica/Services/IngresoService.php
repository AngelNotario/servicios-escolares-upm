<?php

namespace App\Modules\ValidacionAcademica\Services;

use App\Core\Enums\EstadoTramite;
use App\Core\Enums\Permiso;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Models\Preregistro;
use App\Models\User;
use App\Modules\Academico\Services\ParametrosAcademicos;
use App\Modules\Seguridad\Services\BitacoraCambios;
use App\Modules\Solicitudes\Services\SolicitudIngresoService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cierre de la solicitud de ingreso (Servicios Escolares, 11/12/2026):
 * "un aspirante aceptado recibe su matrícula cuando cumple con los requisitos de ingreso".
 *
 * - Requisitos = documentos obligatorios de la convocatoria, validados por Servicios Escolares.
 * - El certificado de bachillerato puede adeudarse: inscripción condicionada con carta compromiso y
 *   un plazo de 6 meses desde el ingreso (parámetro plazo_certificado_meses; normas 9ª, 13ª y 14ª).
 * - Menores de edad: carta firmada por el tutor (formato pendiente de que lo entregue la UPM).
 */
class IngresoService
{
    public const CERTIFICADO = 'CERT_BACHILLERATO';

    public const CARTA_COMPROMISO = 'CARTA_COMPROMISO';

    public const CARTA_TUTOR = 'CARTA_TUTOR';

    public function __construct(
        private readonly TramiteEstadoService $tramites,
        private readonly ParametrosAcademicos $parametros,
        private readonly BitacoraCambios $bitacora,
    ) {}

    public static function esIngreso(Tramite $tramite): bool
    {
        return $tramite->tipo?->clave === SolicitudIngresoService::CLAVE_TIPO;
    }

    public function preregistro(Tramite $tramite): ?Preregistro
    {
        return self::esIngreso($tramite)
            ? Preregistro::query()->with(['persona', 'carrera', 'modalidad', 'convocatoria.periodo'])->where('folio', $tramite->folio)->first()
            : null;
    }

    public function esMenor(Preregistro $preregistro): bool
    {
        $nacimiento = $preregistro->persona->fecha_nacimiento;
        if ($nacimiento === null) {
            return false;
        }
        $corte = $preregistro->convocatoria->periodo->fin_registro ?? $preregistro->convocatoria->fecha_fin;

        return CarbonImmutable::parse($nacimiento)->diffInYears(CarbonImmutable::parse($corte)) < ($this->parametros->entero('edad_mayoria') ?? 18);
    }

    /**
     * Estado de cada documento que pide la convocatoria para esta persona.
     *
     * @return Collection<int, array{clave: string, nombre: string, obligatorio: bool, estado: string, documento_id: ?int}>
     */
    public function requisitos(Preregistro $preregistro): Collection
    {
        $menor = $this->esMenor($preregistro);
        $aplica = ['todos', $menor ? 'menores' : 'mayores'];

        $pedidos = DB::table('convocatoria_documentos as cd')
            ->join('tipos_documento as td', 'td.id', '=', 'cd.tipo_documento_id')
            ->where('cd.convocatoria_id', $preregistro->convocatoria_id)
            ->whereIn('cd.aplica_a', $aplica)
            ->select('td.id', 'td.clave', 'td.nombre', 'cd.obligatorio')
            ->get()
            ->keyBy('clave');

        if ($menor && ! $pedidos->has(self::CARTA_TUTOR)) {
            $carta = DB::table('tipos_documento')->where('clave', self::CARTA_TUTOR)->first(['id', 'clave', 'nombre']);
            if ($carta) {
                $pedidos->put(self::CARTA_TUTOR, (object) ['id' => $carta->id, 'clave' => $carta->clave, 'nombre' => $carta->nombre, 'obligatorio' => true]);
            }
        }

        return $pedidos->values()->map(function (object $pedido) use ($preregistro): array {
            $documento = DB::table('documentos')
                ->where('persona_id', $preregistro->persona_id)
                ->where('tipo_documento_id', $pedido->id)
                ->orderByRaw("CASE estado WHEN 'valido' THEN 0 WHEN 'pendiente' THEN 1 ELSE 2 END")
                ->orderByDesc('id')
                ->first(['id', 'estado']);

            return [
                'clave' => (string) $pedido->clave,
                'nombre' => (string) $pedido->nombre,
                'obligatorio' => (bool) $pedido->obligatorio,
                'estado' => $documento === null ? 'falta' : (string) $documento->estado,
                'documento_id' => $documento === null ? null : (int) $documento->id,
            ];
        });
    }

    public function aceptar(Tramite $tramite, string $matricula, bool $condicionada, User $por, ?string $ip): int
    {
        if (! $por->can(Permiso::TramitesValidar->value)) {
            throw new AuthorizationException('No tienes permiso para aceptar solicitudes de ingreso.');
        }
        $preregistro = $this->preregistro($tramite);
        if ($preregistro === null) {
            throw ValidationException::withMessages(['matricula' => 'Este trámite no es una solicitud de ingreso.']);
        }
        if ($tramite->estado !== EstadoTramite::EnRevision) {
            throw ValidationException::withMessages(['matricula' => 'La matrícula se asigna con la solicitud en revisión.']);
        }

        $matricula = strtoupper(trim($matricula));
        if (! preg_match('/^[A-Z0-9-]{4,20}$/', $matricula)) {
            throw ValidationException::withMessages(['matricula' => 'La matrícula lleva de 4 a 20 letras, números o guiones.']);
        }
        if (DB::table('alumnos')->where('matricula', $matricula)->exists()) {
            throw ValidationException::withMessages(['matricula' => "La matrícula {$matricula} ya está asignada a otro alumno."]);
        }
        if (DB::table('alumnos')->where('persona_id', $preregistro->persona_id)->exists()) {
            throw ValidationException::withMessages(['matricula' => 'Esta persona ya tiene matrícula.']);
        }

        $faltantes = $this->requisitos($preregistro)
            ->filter(fn (array $r) => $r['obligatorio'] && $r['estado'] !== 'valido')
            ->reject(fn (array $r) => $condicionada && $r['clave'] === self::CERTIFICADO);
        if ($faltantes->isNotEmpty()) {
            throw ValidationException::withMessages(['matricula' => 'Faltan requisitos validados: '.$faltantes->pluck('nombre')->implode(', ').'.']);
        }

        $plan = DB::table('planes_estudio')->where('carrera_id', $preregistro->carrera_id)->where('activo', true)
            ->orderByDesc('vigente_desde')->first(['id']);
        if ($plan === null) {
            throw ValidationException::withMessages(['matricula' => 'El programa no tiene un plan de estudios activo; regístralo en Administración → Planes de estudio.']);
        }

        $meses = $this->parametros->entero('plazo_certificado_meses') ?? 6;
        $limite = $condicionada ? now(config('escolares.zona_horaria'))->addMonthsNoOverflow($meses)->toDateString() : null;

        return DB::transaction(function () use ($tramite, $preregistro, $matricula, $condicionada, $limite, $plan, $por, $ip): int {
            $ahora = now();
            $alumnoId = DB::table('alumnos')->insertGetId([
                'persona_id' => $preregistro->persona_id,
                'matricula' => $matricula,
                'carrera_id' => $preregistro->carrera_id,
                'plan_estudio_id' => $plan->id,
                'modalidad_id' => $preregistro->modalidad_id,
                'periodo_ingreso_id' => $preregistro->convocatoria->periodo_id,
                'cuatrimestre_actual' => 1,
                'estatus' => 'activo',
                'inscripcion_condicionada' => $condicionada,
                'certificado_limite' => $limite,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            DB::table('preregistros')->where('id', $preregistro->id)->update([
                'estado' => 'aceptado', 'resuelto_at' => $ahora, 'resuelto_por' => $por->id, 'updated_at' => $ahora,
            ]);

            $this->bitacora->registrar('alumnos', $alumnoId, 'crear', [
                'matricula' => ['anterior' => null, 'nuevo' => $matricula],
                'inscripcion_condicionada' => ['anterior' => null, 'nuevo' => $condicionada],
                'certificado_limite' => ['anterior' => null, 'nuevo' => $limite],
            ], $por, $ip, "Asignación de matrícula (folio {$tramite->folio})");

            $motivo = "Matrícula {$matricula} asignada.";
            if ($condicionada) {
                $motivo .= ' Inscripción condicionada: entrega el certificado de bachillerato a más tardar el '
                    .CarbonImmutable::parse($limite)->format('d/m/Y').'.';
            }
            $this->tramites->cambiar($tramite, EstadoTramite::ListoParaEntrega, $por, $motivo);

            return $alumnoId;
        });
    }

    /**
     * La solicitud acompaña los estados finales del trámite (rechazo o cancelación).
     */
    public function reflejarCierre(Tramite $tramite, EstadoTramite $destino, User $por, ?string $motivo): void
    {
        $estado = match ($destino) {
            EstadoTramite::Rechazado => 'rechazado',
            EstadoTramite::Cancelado => 'cancelado',
            EstadoTramite::EnRevision => 'en_revision',
            default => null,
        };
        if ($estado === null || ! self::esIngreso($tramite)) {
            return;
        }

        $final = $estado !== 'en_revision';
        DB::table('preregistros')->where('folio', $tramite->folio)->update(array_filter([
            'estado' => $estado,
            'resuelto_at' => $final ? now() : null,
            'resuelto_por' => $final ? $por->id : null,
            'motivo_resolucion' => $final ? $motivo : null,
            'updated_at' => now(),
        ], fn ($v) => $v !== null));
    }
}
