<?php

namespace App\Core\Enums;

/**
 * Roles (S1-04). La matriz rol → permisos vive aquí para que el seeder y las pruebas
 * usen la misma fuente. Cambiarla = actualizar docs/06-roles-permisos.md.
 *
 * TODO(levantamiento P8): confirmar si la aprobación final es de control escolar o de secretaría académica.
 */
enum Rol: string
{
    case Alumno = 'alumno';
    case ControlEscolar = 'control_escolar';
    case SecretariaAcademica = 'secretaria_academica';
    case Admin = 'admin';

    /**
     * @return list<Permiso>
     */
    public function permisos(): array
    {
        return match ($this) {
            self::Alumno => [
                Permiso::TramitesCrear,
                Permiso::TramitesVerPropios,
            ],
            self::ControlEscolar => [
                Permiso::TramitesVerTodos,
                Permiso::TramitesTomarRevision,
                Permiso::TramitesValidar,
                Permiso::TramitesEntregar,
                Permiso::DocumentosVerificar,
                Permiso::DocumentosEmitir,
                Permiso::IndicadoresVer,
            ],
            self::SecretariaAcademica => [
                Permiso::TramitesVerTodos,
                Permiso::TramitesValidar,
                Permiso::DocumentosEmitir,
                Permiso::DocumentosRevocar,
                Permiso::IndicadoresVer,
            ],
            self::Admin => [
                Permiso::TramitesVerTodos,
                Permiso::DocumentosRevocar,
                Permiso::IndicadoresVer,
                Permiso::CatalogosAdministrar,
                Permiso::UsuariosAdministrar,
            ],
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alumno => 'Alumno / aspirante',
            self::ControlEscolar => 'Control escolar',
            self::SecretariaAcademica => 'Secretaría académica',
            self::Admin => 'Administrador (DII)',
        };
    }
}
