# 06 · Roles y permisos (S1-04)

**Estado:** propuesta **implementada y probada** (S2-05). Falta confirmar P8 con Servicios Escolares.

Implementación con **spatie/laravel-permission**. El código pregunta por **permisos** (`$user->can(Permiso::TramitesValidar->value)`, `@can`, middleware `permission:`), nunca por roles: cambiar quién hace qué es cambiar la matriz, no el código.

Fuente única de la matriz: `app/Core/Enums/Rol.php` (`permisos()`) y `app/Core/Enums/Permiso.php`. La siembra `RolesPermisosSeeder` (idempotente, corre en cada despliegue).

## Roles
| Rol | Quién | Módulos |
|---|---|---|
| `alumno` | alumnos inscritos y aspirantes aceptados | M1, M3 |
| `control_escolar` | personal operativo de Servicios Escolares | M2, M4 (verificación, emisión, entrega) |
| `secretaria_academica` | autoriza / consulta casos | M2 (aprobación), M4 (emisión, revocación, indicadores) |
| `admin` | DII | catálogos, usuarios, revocación, indicadores, bitácora de cambios |
| `docente` | docentes de la UPM (dic 2026; cuenta institucional por confirmar, P34) | Académico: captura de calificaciones de sus grupos |

## Permisos
| Permiso | alumno | control_escolar | secretaria_academica | admin | docente |
|---|:-:|:-:|:-:|:-:|:-:|
| `tramites.crear` | ✔ | | | | |
| `tramites.ver_propios` | ✔ | | | | |
| `tramites.ver_todos` | | ✔ | ✔ | ✔ | |
| `tramites.tomar_revision` | | ✔ | | | |
| `tramites.pedir_informacion` | | ✔ | | | |
| `tramites.completar_informacion` (solo su trámite) | ✔ | | | | |
| `tramites.validar` (aprobar/rechazar) | | ✔ | ✔ | | |
| `tramites.entregar` | | ✔ | | | |
| `tramites.cancelar` *(siempre con motivo, P17)* | | ✔ | | | |
| `tramites.capturar_presencial` *(solicitud en ventanilla)* | | ✔ | | | |
| `documentos.verificar` | | ✔ | | | |
| `documentos.emitir` | | ✔ | ✔ | | |
| `documentos.revocar` | | | ✔ | ✔ | |
| `indicadores.ver` | | ✔ | ✔ | ✔ | |
| `catalogos.administrar` | | | | ✔ | |
| `usuarios.administrar` | | | | ✔ | |
| `calificaciones.capturar` *(solo sus grupos, acta abierta)* | | | | | ✔ |
| `calificaciones.ver` | | ✔ | ✔ | | |
| `bitacoras.ver` *(provisional P35)* | | | | ✔ | |
| `actas.cerrar` | | ✔ | | | |
| `calificaciones.solicitar_correccion` *(acta cerrada, sus grupos)* | | | | | ✔ |
| `calificaciones.autorizar_correccion` *(visto bueno, P36)* | | | ✔ | | |
| `calificaciones.aplicar_correccion` | | ✔ | | | |
| `alumnos.resolver_situacion` *(baja o repetir, P30)* | | ✔ | | | |

## Acceso a módulos (probado en `tests/Feature/Seguridad/AccesoPorRolTest.php`)
| Ruta | Permiso (cualquiera de) | alumno | control | secretaría | admin |
|---|---|:-:|:-:|:-:|:-:|
| `/validacion` | tomar_revision, validar | 403 | ✔ | ✔ | 403 |
| `/documentos` | verificar, emitir, revocar | 403 | ✔ | ✔ | ✔ |
| `/academico` | calificaciones.capturar, calificaciones.ver | 403 | ✔ (consulta) | ✔ (consulta) | 403 |
| `/seguridad/bitacora` | bitacoras.ver | 403 | 403 | 403 | ✔ |
| `/alumno/historial` | tramites.ver_propios | ✔ | 403 | 403 | 403 |
| `/alumno/reinscripcion`, constancias | tramites.crear (alumno con matrícula) | ✔ | 403 | 403 | 403 |
| `/validacion/presencial` | tramites.capturar_presencial | 403 | ✔ | 403 | 403 |
| `/academico/actas`, `/situacion` | calificaciones.ver (cerrar y resolver: permiso propio) | 403 | ✔ | ✔ (consulta) | 403 |
| `/academico/correcciones` | autorizar / aplicar / solicitar | 403 | ✔ (aplica) | ✔ (autoriza) | 403 |
| `/documentos/emitidos` | verificar, emitir, revocar | 403 | ✔ | ✔ (revoca) | ✔ (revoca) |
| `/verificar` | pública | ✔ | ✔ | ✔ | ✔ |
| `/indicadores` | indicadores.ver | 403 | ✔ | ✔ | ✔ |
| `/admin` (configuración, doc 15) | catalogos.administrar | 403 | 403 | 403 | ✔ |
| `/oferta` | pública | ✔ | ✔ | ✔ | ✔ |
| sin sesión | — | → login | | | |

El docente solo entra a `/academico` (portal docente); la regla de «solo sus grupos y con el acta abierta» la aplica `CalificacionService` (probado en `tests/Feature/Academico/CalificacionesTest.php`).
Los roles y permisos nuevos los aplican en el servidor las migraciones `2026_12_07_100000_roles_docente_y_permisos_academicos` y `2026_12_11_100000_respuestas_servicios_escolares`, sin comandos (doc 16).
`/inicio` redirige según el perfil: admin → `/admin`, docente → `/academico`, alumno → `/alumno`; el personal ve su bandeja (probado en `tests/Feature/Administracion/OfertaYNavegacionTest.php`).

Decisiones de diseño:
- **Admin no valida trámites** (separación de funciones: DII administra el sistema, no decide sobre expedientes).
- **El personal no crea trámites a su nombre** (`tramites.crear` solo alumno; probado).
- Sin registro público: el admin crea las cuentas (Fortify con `registration` desactivado; probado).
- Además del permiso, las **Policies** limitarán por registro (un alumno solo ve sus trámites) cuando existan esas pantallas (M1/M3).
- `/verificar` (Sprint 5) será público con *rate limit*.

Usuarios demo (solo `APP_ENV=local`, contraseña `password`): `alumno@demo.test`, `control.escolar@demo.test`, `secretaria.academica@demo.test`, `admin@demo.test`.

Qué permiso exige cada transición de estado: doc 05 (§ Transiciones y permisos).

**PENDIENTE (P8):** ¿la aprobación final la hace control escolar, secretaría académica o ambos? ¿Hay separación por carrera?
**PENDIENTE (P17):** ¿quién puede cancelar (personal, el propio alumno) y desde qué estados?
