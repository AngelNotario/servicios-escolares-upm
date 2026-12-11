<?php

namespace App\Core\Enums;

/**
 * Permisos del sistema (S1-04, docs/06-roles-permisos.md).
 * El código pregunta por PERMISOS, nunca por roles.
 */
enum Permiso: string
{
    case TramitesCrear = 'tramites.crear';
    case TramitesVerPropios = 'tramites.ver_propios';
    case TramitesVerTodos = 'tramites.ver_todos';
    case TramitesTomarRevision = 'tramites.tomar_revision';
    case TramitesPedirInformacion = 'tramites.pedir_informacion';
    case TramitesCompletarInformacion = 'tramites.completar_informacion';
    case TramitesValidar = 'tramites.validar';
    case TramitesEntregar = 'tramites.entregar';
    case TramitesCancelar = 'tramites.cancelar';
    case DocumentosVerificar = 'documentos.verificar';
    case DocumentosEmitir = 'documentos.emitir';
    case DocumentosRevocar = 'documentos.revocar';
    case IndicadoresVer = 'indicadores.ver';
    case CatalogosAdministrar = 'catalogos.administrar';
    case UsuariosAdministrar = 'usuarios.administrar';
    // Calificaciones (doc 13) y trazabilidad (doc 14), dic 2026.
    case CalificacionesCapturar = 'calificaciones.capturar';
    case CalificacionesVer = 'calificaciones.ver';
    case BitacorasVer = 'bitacoras.ver';

    // Respuestas de Servicios Escolares, 11/12/2026 (doc 16).
    case ActasCerrar = 'actas.cerrar';
    case CorreccionesSolicitar = 'calificaciones.solicitar_correccion';
    case CorreccionesAutorizar = 'calificaciones.autorizar_correccion';
    case CorreccionesAplicar = 'calificaciones.aplicar_correccion';
    case SituacionResolver = 'alumnos.resolver_situacion';
    case TramitesCapturarPresencial = 'tramites.capturar_presencial';

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
