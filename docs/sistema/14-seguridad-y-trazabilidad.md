# 14 · Módulo de seguridad y trazabilidad

**Estado:** diseño propuesto (22/10/2026), punto 15 de la visita. **Implementado (07/12/2026):** bitácora de cambios
(`app/Modules/Seguridad/Services/BitacoraCambios.php`) usada por la captura de calificaciones y el recálculo de
situación académica, y su consulta en `/seguridad/bitacora` (filtro por entidad; provisional solo administrador,
P35). Falta: bitácora de autenticación y de accesos a datos personales, exportación CSV y registrar la propia consulta. Prioridad: **Sprint 3**, porque todo lo que se construya después debe quedar registrado desde el primer día.

## 1. Qué se registra

| Bitácora | Eventos | Datos |
|---|---|---|
| `bitacora_autenticacion` | inicio de sesión exitoso, fallido, cierre, bloqueo por intentos, cambio y restablecimiento de contraseña | usuario (o correo intentado), IP, agente de navegador, resultado, fecha |
| `bitacora_accesos` | **consultas** a datos personales: ver expediente, ver calificaciones, descargar documento, exportar reportes | usuario, rol, acción, recurso (tipo + id), IP, ruta, fecha |
| `bitacora_cambios` | creación, modificación y borrado de registros sensibles: calificaciones, situación académica, parámetros, roles y permisos, usuarios | usuario, entidad, id, **valores antes / después** (solo campos cambiados), motivo si aplica, IP, fecha |
| `tramite_historial` (ya existe) | cambios de estado del trámite | — |

## 2. Cómo se implementa
- **Autenticación:** se escuchan los eventos de Laravel/Fortify (`Login`, `Failed`, `Logout`, `Lockout`, `PasswordReset`). No toca los controladores.
- **Consultas:** middleware `registrar.acceso:<accion>` en las rutas que muestran o descargan datos personales. Se declara en la ruta para que sea explícito y revisable.
- **Cambios:** un *trait* `Auditable` en los modelos sensibles; guarda solo los campos que cambiaron. No se usa un paquete externo, para mantener control y bajo consumo.
- **IP real detrás del proxy:** se usa la IP que entrega Laravel con `TRUSTED_PROXIES` configurado (S2-02). Sin eso todas las IP serían la del proxy.
- **Solo inserción:** la app no tiene permiso de `UPDATE` ni `DELETE` sobre las bitácoras, igual que con el historial de trámites (S2-03).

## 3. Rendimiento en una VM limitada (ADR-006)
- Una inserción por evento, sin `JOIN`s y con índices mínimos: `(usuario_id, created_at)` y `(recurso_tipo, recurso_id)`.
- **Particionado mensual** en PostgreSQL. Borrar o archivar un mes es soltar una partición, no un `DELETE` masivo.
- **Retención** configurable, por ejemplo 12 meses en línea y luego archivo comprimido. La política la define DII (P35).
- No se registran lecturas de catálogos ni páginas sin datos personales.

## 4. Seguridad adicional
- Bloqueo progresivo por intentos fallidos (ya existe el límite de Fortify) y **alerta** al acumular fallos desde una misma IP.
- Sesiones con expiración por inactividad; cierre de las otras sesiones al cambiar contraseña.
- **Segundo factor (2FA)** opcional para el personal interno; recomendado para quien modifica calificaciones.
- Encabezados de seguridad en nginx y cookies `Secure`/`HttpOnly`/`SameSite` (S2-02).
- Permisos por portal: un docente solo ve sus grupos, un alumno solo sus datos (Policies).

## 5. Consulta de bitácoras
- Pantalla en el portal de administración: filtros por usuario, IP, fechas y tipo, con exportación CSV.
- La consulta de bitácoras **también se registra**.

## 6. Pendiente (P35)
- Tiempo de retención y quién puede consultar las bitácoras.
- Si DII tiene un sistema central de registros (syslog o SIEM) al que haya que enviarlas.
- Política de contraseñas institucional.
