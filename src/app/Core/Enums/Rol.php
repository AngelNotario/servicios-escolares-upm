<?php

namespace App\Core\Enums;

/**
 * Roles (S1-04). La matriz rol → permisos vive aquí para que el seeder y las pruebas
 * usen la misma fuente. Cambiarla = actualizar docs/06-roles-permisos.md.
 *
 * TODO(levantamiento P8): confirmar si la aprobación final es de control escolar o de secretaría académica.
 * TODO(levantamiento P17): confirmar quién puede cancelar (hoy solo control escolar).
 * TODO(levantamiento P34): confirmar si los docentes ya tienen cuenta institucional.
 * TODO(levantamiento P35): confirmar quién consulta las bitácoras (hoy solo el administrador).
 */
enum Rol: string
{
    case Alumno = 'alumno';
    case ControlEscolar = 'control_escolar';
    case SecretariaAcademica = 'secretaria_academica';
    case Admin = 'admin';
    case Docente = 'docente';

    /**
     * @return list<Permiso>
     */
    public function permisos(): array
    {
        return match ($this) {
            self::Alumno => [
                Permiso::TramitesCrear,
                Permiso::TramitesVerPropios,
                Permiso::TramitesCompletarInformacion,   // solo sobre sus propios trámites
            ],
            self::ControlEscolar => [
                Permiso::TramitesVerTodos,
                Permiso::TramitesTomarRevision,
                Permiso::TramitesPedirInformacion,
                Permiso::TramitesValidar,
                Permiso::TramitesEntregar,
                Permiso::TramitesCancelar,               // siempre con motivo (P17, 11/12/2026)
                Permiso::TramitesCapturarPresencial,     // la inscripción también es presencial
                Permiso::DocumentosVerificar,
                Permiso::DocumentosEmitir,
                Permiso::IndicadoresVer,
                Permiso::CalificacionesVer,
                Permiso::ActasCerrar,
                Permiso::CorreccionesAplicar,            // ejecuta la corrección ya autorizada por SAC
                Permiso::SituacionResolver,              // registra baja o repetición de cuatrimestre
            ],
            self::SecretariaAcademica => [
                Permiso::TramitesVerTodos,
                Permiso::TramitesValidar,
                Permiso::DocumentosEmitir,
                Permiso::DocumentosRevocar,
                Permiso::IndicadoresVer,
                Permiso::CalificacionesVer,
                Permiso::CorreccionesAutorizar,          // visto bueno de SAC (P36, 11/12/2026)
            ],
            self::Admin => [
                Permiso::TramitesVerTodos,
                Permiso::DocumentosRevocar,
                Permiso::IndicadoresVer,
                Permiso::CatalogosAdministrar,
                Permiso::UsuariosAdministrar,
                Permiso::BitacorasVer,                   // TODO(levantamiento P35): provisional
            ],
            // Captura calificaciones solo de sus grupos y con el acta abierta (lo valida CalificacionService).
            self::Docente => [
                Permiso::CalificacionesCapturar,
                Permiso::CorreccionesSolicitar,          // después del cierre del acta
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
            self::Docente => 'Docente',
        };
    }
}
