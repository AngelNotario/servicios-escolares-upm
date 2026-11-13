# 00 · Visión y alcance

## Objetivo del sistema
Sistema institucional para el departamento de **Servicios Escolares de la UPM**, organizado en tres ejes funcionales:

1. **Ingreso** — aspirantes aceptados a primer cuatrimestre (datos, documentos por convocatoria, candado del certificado de bachillerato).
2. **Reinscripción** — alumnos en tránsito (2.º cuatrimestre en adelante).
3. **Calificaciones** — información que determina el estatus *promovido / no promovido*.

## Módulos técnicos

| Módulo | Responsable | Cara | Resumen |
|---|---|---|---|
| 1 · Solicitudes, catálogo, folios y estados | José Alberto Hernández Silva | Alumno | El alumno/aspirante crea la solicitud; se genera folio SE-AAAA-XXXX |
| 2 · Validación académica | **Ángel Eduardo Notario Posadas** | Back-office | Revisar expediente y situación académica con reglas claras antes de aprobar |
| 3 · Portal de seguimiento | José Alberto Hernández Silva | Alumno | Consulta de estado e historial del trámite |
| 4 · Documentos, verificación e indicadores | **Ángel Eduardo Notario Posadas** | Back-office | Recibir/verificar documentos, emitir documentos con folio verificable (SHA-256), tablero de indicadores |

Transversal (todos): catálogo de trámites, folio, máquina de estados, roles, modelo ER, contrato entre módulos.

## Ampliación del alcance (visita 22/10/2026)
La visita a la UPM agregó al sistema (detalle en `levantamiento/2026-10-22-visita-upm-requisitos.md`):
- **Portales:** alumno, Servicios Escolares (interno), docentes (subida de calificaciones), administración y verificación pública.
- **Pre-registro y registro** como base de todo el sistema y de sus datos.
- **Calificaciones a fondo:** actas, extraordinario, créditos, regularidad (reprobación acumulada ≥ 4, plazos de regularización y recuperación) y alertas.
- **Ingreso:**
  - antifraude del certificado de bachillerato;
  - cambio de carrera;
  - regla de edad e INE para menores;
  - modalidades escolarizada, mixta y dual.
- **Formatos** que cambian por año (911) y **métricas** desde el origen de los datos.
- **Seguridad y trazabilidad:** bitácoras con IP de login, consultas y cambios.
- **Operación:** una sola base de datos con todo (ADR-005) y una VM limitada y migrable en Proxmox (ADR-006, `infra/requisitos-vm.md`).

El reparto entre la residencia (MVP) y una fase 2 está en `03-plan-desarrollo.md`.

## Mi alcance (M2 + M4)
Lo usa el **personal del área**, no alumnos ni aspirantes:
- **Validación académica:** bandeja de trámites "recibidos", revisión de expediente, ejecución de reglas en servidor, aprobar / pedir información / rechazar con motivo.
- **Documentos:** verificación de documentos entregados (CURP/cadena legible, código de barras, validación manual), emisión de constancias/expedientes en PDF con folio + hash SHA-256 y verificación pública.
- **Indicadores:** pocos KPI con fórmula acordada con el área, calculados desde la propia BD.

## Fuera de alcance (MVP)
- Pagos en línea.
- Integración real con RENAPO hasta confirmar acceso (S1-11).
- Escritura sobre el padrón de alumnos institucional (solo lectura, S2-06).
- App móvil.

## Criterios de éxito (medir antes/después)
- Tiempo de validación por expediente (min) — línea base tomada en el levantamiento.
- Tiempo de emisión de un documento (de solicitud a "listo para entrega").
- % de trámites rechazados por documentación incompleta.
- 100 % de documentos emitidos verificables por folio/hash.

## Restricciones
- Residencia de 480 h por residente, modalidad remota.
- Infraestructura UPM: Proxmox (CT LXC), subdominio `servicios-escolares.upm.edu.mx` con TLS tras proxy.
- Datos personales: la UPM es sujeto obligado → aplicar Ley General de Protección de Datos Personales en Posesión de Sujetos Obligados (aviso de privacidad, mínimo privilegio, datos de prueba anonimizados).
- **S1-10: primeras 2 semanas son levantamiento; no se construyen reglas de negocio antes.**
