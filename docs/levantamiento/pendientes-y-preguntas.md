# Pendientes y preguntas abiertas

Cada pregunta se cierra con fecha, respuesta y quién respondió; luego se actualiza el doc afectado y se busca su `TODO(levantamiento P#)` en el código.

| # | Pregunta | Doc | Bloquea | Estado | Respuesta |
|---|---|---|---|---|---|
| P1 | Agendar entrevistas con Servicios Escolares | levantamiento | S1-01, S1-07, S1-09 | Abierta | |
| P2 | Copia del formato SRG-14 actual | 04, 08 | S1-05 (datos del alumno), S1-07 | Abierta | |
| P3 | ¿Hay acceso a un servicio de validación de CURP ante RENAPO para la UPM? | 09 | S1-11 | Abierta | Ver hallazgos en doc 09 §C |
| P4 | ¿Aprueban folio verificable con código + QR + SHA-256? | ADR-002 | Sprint 5 | Abierta | |
| P5 | ¿Quién valida la lista de indicadores y sus fórmulas? | 10 | Sprint 6 | Abierta | |
| P6 | ¿Datos de prueba anonimizados de expedientes? | 04, 08 | Sprint 3 | Abierta | |
| ~~P7~~ | ~~¿Existe estado "requiere corrección" (devolver sin rechazar)?~~ | 05 | S1-03 | **Cerrada 2026-10-09** | Sí: *espera de información*. Acta de reunión: 7 estados (ADR-004) |
| P8 | Aprobación final: ¿control escolar o secretaría académica? ¿Separación por carrera? | 06 | S1-04 (cierre) | Abierta | Hoy ambos roles pueden validar |
| P9 | Estructura del padrón y cuenta de solo lectura por VPN | 04, 07, infra/S2-06 | S2-06 | Abierta | Solicitud redactada en infra/S2-06 |
| P10 | Criterio exacto de promovido / no promovido | 08 | S1-09 | Abierta | |
| P11 | Tolerancia de entrega del certificado de bachillerato | 08 | S1-07 | Abierta | |
| P12 | Normativa aplicable a verificación documental ("desde 2018") | 09 | S1-08 | Abierta | |
| P13 | ¿Más de 9 999 trámites al año? (folio de 5 dígitos) | 05 | — | Abierta | El código ya lo soporta |
| P14 | Formato del periodo / cuatrimestre (p. ej. `2026-3`) | 04 | Sprint 3 | Abierta | |
| P15 | Colores e identidad institucional para la interfaz | 02 | — | Abierta | Hoy azul provisional |
| P16 | Infraestructura: ¿BD en el mismo CT o en servidor PostgreSQL de DII? ¿Repo en organización de DII? | infra | S2-01, S2-03, S2-04 | Abierta | |
| P17 | Cancelado: ¿quién puede cancelar (personal / alumno)? ¿desde qué estados? ¿se pide motivo? | 05, 06 | S1-03 (cierre) | Abierta | Provisional: control escolar, desde recibido / en revisión / espera; motivo opcional |
| P18 | Espera de información: ¿plazo para completar? ¿qué pasa si el alumno no responde? | 05, 10 | Sprint 3 | Abierta | |
| ~~P0~~ | ~~PHP local 8.2 vs Laravel 13~~ | 12 | S2-05 | **Cerrada 2026-10-09** | PHP 8.4.26 en `C:\php84` (ADR-003) |
