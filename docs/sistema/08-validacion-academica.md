# 08 · Módulo 2 · Validación académica (S1-07, S1-09)

**Estado:** diseño del motor listo. **Las reglas concretas NO están acordadas**: dependen de S1-10 (P10, P11, P2). Nada de esta sección se programa como regla definitiva antes de llenar las tablas de decisión de abajo con Servicios Escolares.

## Qué hace
1. **Bandeja**: trámites `recibido` y `en_revision`, filtrables por eje, tipo, antigüedad; resalta los que exceden `dias_atencion`.
2. **Revisión**: datos del solicitante, documentos (con estado de verificación de M4), resultado de reglas, historial.
3. **Evaluación**: ejecuta reglas en servidor y guarda cada resultado en `validaciones_academicas`.
4. **Decisión**: aprobar (si todas las obligatorias cumplen), **pedir información** (indicando qué falta; el trámite pasa a *espera de información* hasta que el alumno complete) o rechazar con motivo. Todo pasa por `TramiteEstadoService`.

## Motor de reglas
```php
interface ReglaAcademica
{
    public function clave(): string;           // 'ingreso.certificado_bachillerato'
    public function aplicaA(Tramite $t): bool; // por eje/tipo
    public function evaluar(Tramite $t): ResultadoRegla; // cumple, motivo, obligatoria
}
```
- Una clase por regla en `app/Modules/ValidacionAcademica/Rules/{Ingreso|Reinscripcion}`.
- Parámetros (tolerancias, fechas de convocatoria) en `reglas_validacion.parametros`, no en código.
- Cada regla con prueba unitaria de casos cumple / no cumple / límite.

## Reglas de Ingreso (S1-07) — PENDIENTE DE LEVANTAMIENTO
| Clave | Descripción tentativa | Fuente |
|---|---|---|
| `ingreso.datos_aspirante_completos` | Datos obligatorios del aspirante capturados | SRG-14 |
| `ingreso.documentos_convocatoria` | Están todos los documentos que exige la convocatoria y están verificados | convocatoria vigente |
| `ingreso.certificado_bachillerato` | **Candado**: certificado entregado o dentro de la tolerancia de entrega; al recibirlo se valida de inmediato | nota Notion: "Tolerancia de entrega; validación inmediata al recibirlo" |
| `ingreso.curp_valida` | CURP con formato y dígito verificador correctos (y RENAPO si hay acceso) | M4 |

## Reglas de Reinscripción / Calificaciones (S1-09) — PENDIENTE
| Clave | Descripción tentativa |
|---|---|
| `reinscripcion.estatus_promovido` | El alumno está *promovido* según el flujo de calificaciones del periodo anterior |
| `reinscripcion.cuatrimestre_valido` | 2.º cuatrimestre en adelante (alumnos en tránsito) |
| `reinscripcion.sin_adeudos` | ¿Aplica? (preguntar: biblioteca, pagos) |

## Tablas de decisión para llenar en la entrevista (S1-10)
Formato: una fila por caso. Lo que la persona diga va en sus palabras en la minuta; aquí queda la regla ya acordada.

**Ingreso · certificado de bachillerato (P11)**
| ¿Entregó certificado? | ¿Dentro de tolerancia? | ¿Otros documentos completos? | Resultado | Quién autoriza excepción |
|---|---|---|---|---|
| Sí, válido | — | Sí | Cumple | — |
| No | Sí (≤ ___ días desde ___) | Sí | ¿Cumple condicionado? | |
| No | No | — | ¿Rechazo / baja / prórroga? | |
| Sí, con observaciones | — | — | | |

**Reinscripción · promovido / no promovido (P10)**
| Materias no acreditadas en el periodo | ¿Extraordinario aprobado? | ¿Recursamiento? | Estatus | ¿Puede reinscribirse? |
|---|---|---|---|---|
| 0 | — | — | Promovido | Sí |
| 1 | | | | |
| ≥ ___ | | | | |

**Preguntas para S1-10:** ¿qué hace a un alumno *no promovido* (n.º de materias reprobadas, extraordinarios, recursamiento)? ¿quién captura calificaciones y cuándo se cierran? ¿qué excepciones existen y quién las autoriza?

## Métrica
Tiempo de validación por expediente = de la primera entrada a `en_revision` hasta `listo_para_entrega` o `rechazado`, desde `tramite_historial`, **descontando los periodos en `espera_informacion`** (ese tiempo depende del alumno, no del área). Propuesta a validar con el área (doc 10).
