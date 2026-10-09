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
| `admin` | DII | catálogos, usuarios, revocación, indicadores |

## Permisos
| Permiso | alumno | control_escolar | secretaria_academica | admin |
|---|:-:|:-:|:-:|:-:|
| `tramites.crear` | ✔ | | | |
| `tramites.ver_propios` | ✔ | | | |
| `tramites.ver_todos` | | ✔ | ✔ | ✔ |
| `tramites.tomar_revision` | | ✔ | | |
| `tramites.pedir_informacion` | | ✔ | | |
| `tramites.completar_informacion` (solo su trámite) | ✔ | | | |
| `tramites.validar` (aprobar/rechazar) | | ✔ | ✔ | |
| `tramites.entregar` | | ✔ | | |
| `tramites.cancelar` *(provisional P17)* | | ✔ | | |
| `documentos.verificar` | | ✔ | | |
| `documentos.emitir` | | ✔ | ✔ | |
| `documentos.revocar` | | | ✔ | ✔ |
| `indicadores.ver` | | ✔ | ✔ | ✔ |
| `catalogos.administrar` | | | | ✔ |
| `usuarios.administrar` | | | | ✔ |

## Acceso a módulos (probado en `tests/Feature/Seguridad/AccesoPorRolTest.php`)
| Ruta | Permiso (cualquiera de) | alumno | control | secretaría | admin |
|---|---|:-:|:-:|:-:|:-:|
| `/validacion` | tomar_revision, validar | 403 | ✔ | ✔ | 403 |
| `/documentos` | verificar, emitir, revocar | 403 | ✔ | ✔ | ✔ |
| `/indicadores` | indicadores.ver | 403 | ✔ | ✔ | ✔ |
| sin sesión | — | → login | | | |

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
