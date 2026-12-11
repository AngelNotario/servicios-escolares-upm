# 03 · Plan de desarrollo v3 (propuesta del equipo, nov 2026)

**Origen:** paquete de demostración v3 del equipo (`LEEME-V3.txt`), integrado al repositorio el 07/12/2026.
**Relación con el plan v2:** el v2 (`03-plan-desarrollo.md`) sigue siendo el detalle por tarea; el v3 reordena los
sprints por eje funcional. Si el asesor y DII aprueban el v3, el v2 se reacomoda a este orden.

**Capacidad:** 480 horas por residente; 8 sprints de dos semanas.

**Infraestructura:** base única (ADR-005), provisional mientras no se autorice una segunda conexión institucional.
Proxmox/Linux con Docker Compose, medición de recursos, respaldos y restauración (ADR-006).

| Sprint | Contenido |
|---|---|
| S1 | Arquitectura y seguridad |
| S2 | Ingreso, modalidades, edad e INE |
| S3 | Portal del alumno y seguimiento |
| S4 | Documentos y autenticidad |
| S5 | Calificaciones y créditos |
| S6 | Regularización, cambio de carrera y reinscripción |
| S7 | Métricas y formatos 911 versionados |
| S8 | Integración, auditoría, pruebas y despliegue |

**Reglas pendientes de confirmar con Servicios Escolares:** escala oficial (P24), plazos de recuperación y
condiciones de repetición (P30), carrera dual (P26), verificación oficial de certificados (P23) y permisos
institucionales (P8, P34). Las alertas por 4 o más reprobadas quedan sujetas al reglamento.

## Avance contra el v3 (07/12/2026)
| Sprint | Estado |
|---|---|
| S1 | Núcleo, roles, base única y bitácora de cambios hechos; faltan bitácoras de autenticación y de accesos (doc 14) |
| S2 | Solicitud de ingreso con modalidades hecha; regla de edad e INE pendiente (P28) |
| S3 | Portal del alumno y seguimiento hechos (módulos 1 y 3) |
| S4 | Recepción y revisión de documentos hecha; emisión con SHA-256 y antifraude pendientes |
| S5 | Captura docente, créditos e historial hechos; cierre de acta y correcciones pendientes (P24, P36) |
| S6 | Pendiente (situación académica básica ya se calcula) |
| S7 | Tablero inicial de indicadores hecho; formatos 911 pendientes (P29) |
| S8 | Pendiente |
| Transversal | Configuración administrable (`/admin`), oferta pública y navegación por perfil hechas el 07/12/2026 sobre el diseño provisional del doc 15 (ADR-007) |
| Cierre (11/12/2026) | Con las respuestas de Servicios Escolares: bandeja de trámites, matrícula e inscripción condicionada, ventanilla, reinscripción, constancias con QR y SHA-256, cierre de actas, correcciones y no promovidos (doc 16) |
