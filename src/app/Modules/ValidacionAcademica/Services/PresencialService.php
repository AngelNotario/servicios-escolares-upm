<?php

namespace App\Modules\ValidacionAcademica\Services;

use App\Core\Enums\Permiso;
use App\Core\Enums\Rol;
use App\Models\Convocatoria;
use App\Models\Preregistro;
use App\Models\User;
use App\Modules\Solicitudes\Services\SolicitudIngresoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Solicitud de ingreso recibida en ventanilla (la inscripción es en línea y presencial).
 * Servicios Escolares captura los datos; el sistema crea la cuenta del aspirante con una contraseña
 * temporal para que después dé seguimiento en línea a su folio.
 */
class PresencialService
{
    public function __construct(private readonly SolicitudIngresoService $solicitudes) {}

    /**
     * @param  array<string, mixed>  $datos
     * @return array{preregistro: Preregistro, contrasena: ?string}
     */
    public function registrar(array $datos, Convocatoria $convocatoria, User $personal): array
    {
        if (! $personal->can(Permiso::TramitesCapturarPresencial->value)) {
            throw new AuthorizationException('No tienes permiso para capturar solicitudes presenciales.');
        }

        return DB::transaction(function () use ($datos, $convocatoria, $personal): array {
            $contrasena = null;
            $aspirante = User::query()->where('email', $datos['correo'])->lockForUpdate()->first();

            if ($aspirante === null) {
                $contrasena = Str::password(12, symbols: false);
                $aspirante = User::create([
                    'name' => trim("{$datos['nombres']} {$datos['primer_apellido']}"),
                    'email' => $datos['correo'],
                    'password' => $contrasena,
                ]);
                $aspirante->assignRole(Rol::Alumno->value);
            } elseif (! $aspirante->hasRole(Rol::Alumno->value)) {
                throw ValidationException::withMessages(['correo' => 'Ese correo pertenece a una cuenta del personal; usa el correo del aspirante.']);
            }

            $preregistro = $this->solicitudes->registrar($aspirante, $convocatoria, $datos, $personal);

            return ['preregistro' => $preregistro, 'contrasena' => $contrasena];
        });
    }
}
