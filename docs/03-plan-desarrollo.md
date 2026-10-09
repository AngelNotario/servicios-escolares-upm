# 03 · Plan de desarrollo (Ángel · M2 + M4)

480 h ≈ 16 semanas a ~30 h/sem → 8 sprints de 2 semanas. Fechas reales se ajustan al calendario de la residencia.
Marca `[x]` al terminar. Los IDs coinciden con el backlog de Notion.
Leyenda: `[x]` hecho y verificado · `[~]` propuesta lista / implementado, **falta validación** con el equipo o el área · `[ ]` pendiente.

## Sprint 1 · Levantamiento y diseño (sem 1–2) — **sin código de negocio**
- [ ] S1-10 Entrevistas con Servicios Escolares + revisión del formato SRG-14 → `levantamiento/` *(guion y plantilla de minuta listos; falta agendar — P1, P2)*
- [ ] S1-01 Catálogo de trámites del MVP (requisitos y etapas) *(tabla `tipos_tramite` lista; contenido depende de S1-10)*
- [x] S1-02 Formato del folio SE-2026-XXXX y reglas de generación/unicidad → doc 05 *(implementado y probado con concurrencia; P13 abierta)*
- [~] S1-03 Máquina de estados → doc 05 *(**7 estados del acta** implementados y probados — ADR-004; falta P17 cancelación y P18 plazo de espera)*
- [~] S1-04 Roles y permisos → doc 06 *(implementados y probados; falta P8)*
- [~] S1-05 Modelo ER y esquema inicial PostgreSQL → doc 04 *(Core migrado; M2/M4 diseñados; faltan P2, P14)*
- [~] S1-06 Contrato de intercambio entre módulos → doc 07 *(interfaces en código; acordar con José Alberto)*
- [ ] S1-07 Reglas de Ingreso → doc 08 *(tablas de decisión listas para la entrevista; P11)*
- [~] S1-08 Flujo de verificación documental → doc 09 *(flujo diseñado; P12 normativa)*
- [ ] S1-09 Reglas de Reinscripción y Calificaciones → doc 08 *(tablas de decisión listas; P10)*
- [x] S1-11 Investigación API/servicio CURP-RENAPO → doc 09 §C *(conclusión: sin API pública; vía convenio; P3 a DII)*
- [ ] Línea base: tiempo actual de validación por expediente y de emisión de documento
**Entregable:** docs 04–10 en estado "Acordado".

## Sprint 2 · Infraestructura y esqueleto (sem 3–4)
- [x] S2-05 Esqueleto Laravel 13 + Fortify + Bootstrap + spatie/permission + estructura de módulos (doc 02)
- [x] Migraciones Core: users, roles, tipos_tramite, tramites, tramite_historial, folio_consecutivos
- [x] `FolioService` + `TramiteEstadoService` con pruebas (concurrencia de folio, transiciones inválidas) — 100 pruebas en verde tras pasar a 7 estados
- [~] S2-04 CI: Pint, Larastan, pruebas con PostgreSQL en GitHub Actions *(workflows listos; se activan al subir el repo a GitHub; despliegue espera runner en el CT)*
- [~] S2-01/02/03 CT Proxmox, subdominio TLS, PostgreSQL mínimo privilegio + respaldos *(runbooks en `infra/`, SQL probado; ejecuta DII — P16)*
- [~] S2-06 Padrón solo lectura *(contrato + fake + `padron:probar` hechos; solicitud a DII redactada; bloqueado por P9)*

## Sprint 3 · M2 Validación académica — núcleo (sem 5–6)
- [ ] Bandeja de trámites (filtros por eje, estado, antigüedad; paginación)
- [ ] Vista de revisión de expediente (datos + documentos + historial)
- [ ] Motor de reglas: interfaz `ReglaAcademica`, resultado {cumple, motivo, severidad}
- [ ] Reglas de Ingreso acordadas en S1-07 (incl. candado del certificado de bachillerato con tolerancia)
- [ ] Aprobar / pedir información (qué falta) / rechazar con motivo → `TramiteEstadoService`; notificación por correo institucional

## Sprint 4 · M2 Reinscripción/Calificaciones + M4 verificación documental (sem 7–8)
- [ ] Reglas de Reinscripción (promovido/no promovido desde calificaciones del padrón)
- [ ] Recepción de documentos: disco privado, tipo MIME, tamaño, hash SHA-256 al subir
- [ ] Verificación: CURP (formato + dígito verificador), lectura de código de barras/cadena, validación manual con evidencia
- [ ] Registro de quién verificó, método y resultado

## Sprint 5 · M4 Emisión y verificación pública (sem 9–10)
- [ ] Plantillas PDF (constancia, expediente) con DomPDF
- [ ] Emisión: folio + código de verificación + QR → guardar SHA-256 del PDF final (ADR-002)
- [ ] Página pública `/verificar`: por código/QR y por carga del PDF (compara hash)
- [ ] Revocación de documento emitido con motivo

## Sprint 6 · M4 Indicadores (sem 11–12)
- [ ] KPI acordados con Servicios Escolares (doc 10) como vistas SQL + clases Query
- [ ] Tablero (Bootstrap + Chart.js) con filtros por periodo/eje; exportación CSV
- [ ] Pruebas de cada fórmula contra datos semilla conocidos

## Sprint 7 · Integración y pruebas (sem 13–14)
- [ ] Integración completa con M1/M3 (flujo extremo a extremo)
- [ ] Pruebas con usuarios del área; ajustes
- [ ] Medición después: tiempos vs. línea base
- [ ] Revisión de seguridad: autorización por política, archivos privados, rate limit en `/verificar`

## Sprint 8 · Despliegue y cierre (sem 15–16)
- [ ] Despliegue a producción en CT; respaldos verificados
- [ ] Manual de usuario (personal) y manual técnico
- [ ] Informe técnico de residencia (resultados, métricas antes/después)

## Riesgos
| Riesgo | Mitigación |
|---|---|
| Entrevistas se retrasan (bloquea S1-01/07/09) | Construir infra y Core (sin reglas) mientras tanto; reglas como clases aisladas fáciles de cambiar |
| Sin acceso a RENAPO | Validación local de CURP + verificación manual con evidencia |
| Sin datos de prueba | Seeder anonimizado con casos límite definidos con el área |
| Acceso al padrón tarde | `PadronAlumnosContract` con implementación fake |
| Choques de código entre residentes | Monolito modular, PRs pequeños, `app/Core` solo por PR revisado |
