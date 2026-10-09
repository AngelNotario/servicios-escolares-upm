# 10 · Módulo 4 · Indicadores — PROPUESTA PARA VALIDAR CON EL ÁREA

Lección del trabajo relacionado (TIDA, UABC 2022): **pocos KPI, con fórmula acordada antes de programar**. Pregunta abierta de la exposición: *¿quién de Servicios Escolares valida la lista y cómo se calcula cada uno?*

| Clave | Indicador | Fórmula (borrador) | Fuente | Periodicidad |
|---|---|---|---|---|
| `tiempo_validacion` | Tiempo promedio de validación | promedio(`fin_revision` − `inicio_revision` − tiempo en `espera_informacion`) en horas hábiles | `tramite_historial` | semanal |
| `tiempo_emision` | Tiempo de solicitud a documento listo | promedio(`listo_para_entrega` − `recibido`) | `tramite_historial` | semanal |
| `espera_informacion` | % de trámites a los que se pidió información y tiempo promedio de respuesta del alumno | con espera / cerrados × 100; promedio(`en_revision` posterior − `espera_informacion`) | `tramite_historial` | mensual |
| `tramites_por_estado` | Trámites abiertos por estado (recibido, en revisión, espera de información, listo para entrega) y eje | conteo agrupado | `tramites` | diaria |
| `tasa_rechazo` | % rechazados y motivos principales | rechazados / cerrados × 100 | `tramite_historial` | mensual |
| `cancelados` | % cancelados y en qué estado se cancelaron | cancelados / cerrados × 100 | `tramite_historial` | mensual |
| `fuera_de_plazo` | Trámites que exceden `dias_atencion` | conteo | `tramites`, `tipos_tramite` | diaria |
| `promovidos` | % promovidos / no promovidos por carrera y cuatrimestre | promovidos / total × 100 | padrón (solo lectura) | por periodo |

Implementación:
- Una vista SQL `vw_ind_<clave>` (archivo en `database/sql/views/`, aplicado por migración) + una clase en `Indicadores/Queries/`.
- `IndicadoresService` con caché corta (5–15 min).
- Tablero: tarjetas KPI + gráficas (Chart.js), filtros por periodo y eje, exportar CSV.
- Cada fórmula tiene prueba con datos semilla de resultado conocido.

**Para cada KPI acordar:** definición, fórmula, meta, responsable, quién lo consulta.
