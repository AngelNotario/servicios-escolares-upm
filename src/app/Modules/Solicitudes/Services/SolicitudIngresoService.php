<?php

namespace App\Modules\Solicitudes\Services;

use App\Core\Models\TipoTramite;
use App\Core\Models\Tramite;
use App\Core\Services\TramiteEstadoService;
use App\Models\Convocatoria;
use App\Models\Persona;
use App\Models\Preregistro;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Módulo 1 · Registra la solicitud de ingreso de un aspirante:
 * persona (o actualiza la suya) + pre-registro «enviado» + trámite «recibido» con folio SE-AAAA-XXXX,
 * todo en una transacción. El folio del pre-registro es el del trámite.
 */
class SolicitudIngresoService
{
    public const CLAVE_TIPO = 'INGRESO_SOLICITUD';

    public function __construct(private readonly TramiteEstadoService $tramites) {}

    /**
     * @param  array<string, mixed>  $datos  Datos ya validados por SolicitudIngresoRequest.
     */
    /**
     * @param  array<string, mixed>  $datos
     * @param  User|null  $capturadoPor  Personal de Servicios Escolares cuando la solicitud se recibe en ventanilla.
     */
    public function registrar(User $aspirante, Convocatoria $convocatoria, array $datos, ?User $capturadoPor = null): Preregistro
    {
        $tipo = TipoTramite::query()->where('clave', self::CLAVE_TIPO)->where('activo', true)->first();
        if ($tipo === null) {
            throw ValidationException::withMessages(['solicitud' => 'La solicitud de ingreso no está disponible por ahora.']);
        }

        return DB::transaction(function () use ($aspirante, $convocatoria, $datos, $tipo, $capturadoPor): Preregistro {
            $persona = $this->persona($aspirante, $datos);

            $yaExiste = Preregistro::query()
                ->where('persona_id', $persona->id)
                ->where('convocatoria_id', $convocatoria->id)
                ->exists();
            if ($yaExiste) {
                throw ValidationException::withMessages(['solicitud' => 'Ya tienes una solicitud en esta convocatoria.']);
            }

            /** @var Tramite $tramite */
            $tramite = $this->tramites->iniciar($tipo, $aspirante, [
                'convocatoria_id' => $convocatoria->id,
                'carrera_id' => (int) $datos['carrera_id'],
                'modalidad_id' => (int) $datos['modalidad_id'],
            ] + ($capturadoPor ? ['capturado_por' => $capturadoPor->id] : []), $convocatoria->periodo->clave ?? null);

            if ($capturadoPor) {
                // La inscripción puede ser en línea o presencial (Servicios Escolares, 11/12/2026).
                $tramite->canal = 'presencial';
                $tramite->save();
            }

            return Preregistro::create([
                'folio' => $tramite->folio,
                'persona_id' => $persona->id,
                'convocatoria_id' => $convocatoria->id,
                'carrera_id' => (int) $datos['carrera_id'],
                'modalidad_id' => (int) $datos['modalidad_id'],
                'bachillerato_escuela' => $datos['bachillerato_escuela'],
                'bachillerato_promedio' => $datos['bachillerato_promedio'],
                'estado' => 'enviado',
                'enviado_at' => now(),
            ]);
        });
    }

    /**
     * La persona del usuario: se crea la primera vez o se actualizan sus datos de contacto.
     *
     * @param  array<string, mixed>  $datos
     */
    private function persona(User $aspirante, array $datos): Persona
    {
        $campos = [
            'curp' => $datos['curp'],
            'nombres' => trim((string) $datos['nombres']),
            'primer_apellido' => trim((string) $datos['primer_apellido']),
            'segundo_apellido' => isset($datos['segundo_apellido']) ? trim((string) $datos['segundo_apellido']) : null,
            'fecha_nacimiento' => $datos['fecha_nacimiento'],
            'sexo' => $datos['sexo'],
            'correo' => $datos['correo'],
            'telefono' => $datos['telefono'],
            'entidad_residencia' => $datos['entidad_residencia'],
            'municipio_residencia' => $datos['municipio_residencia'],
            'domicilio' => $datos['domicilio'],
            'codigo_postal' => $datos['codigo_postal'],
        ];

        $conCurp = Persona::query()->where('curp', $campos['curp'])->lockForUpdate()->first();
        $propia = $aspirante->persona_id ? Persona::query()->lockForUpdate()->find($aspirante->persona_id) : null;

        if ($conCurp && $conCurp->id !== $propia?->id) {
            throw ValidationException::withMessages(['curp' => 'Esta CURP ya está registrada con otra cuenta. Acude a Servicios Escolares.']);
        }

        if ($propia) {
            // La identidad (CURP, nombre, nacimiento) no se cambia desde aquí si ya tiene una.
            if ($propia->curp && $propia->curp !== $campos['curp']) {
                throw ValidationException::withMessages(['curp' => 'Tu cuenta ya tiene otra CURP registrada. Acude a Servicios Escolares para corregirla.']);
            }
            $propia->fill($campos)->save();

            return $propia;
        }

        $persona = Persona::create($campos);
        $aspirante->persona_id = $persona->id;
        $aspirante->save();

        return $persona;
    }
}
