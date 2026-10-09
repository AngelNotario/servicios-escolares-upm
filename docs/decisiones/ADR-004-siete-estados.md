# ADR-004 · Máquina de estados de 7 estados (reemplaza la versión de 5)

- **Estado:** Aceptada (acta de la reunión del equipo; lámina 11 del seminario). Cancelación provisional hasta S1-10.
- **Fecha:** 2026-10-09
- **Decide:** equipo de residentes · registra Ángel Eduardo Notario Posadas

## Contexto
La primera implementación (S2-05) tenía 5 estados (`recibido`, `en_revision`, `listo`, `entregado`, `rechazado`). El acta de la reunión acordó 7 y el nombre «listo para entrega». La presentación mostraba 5 y abreviaba el nombre; se corrigió.

## Decisión
1. Estados: `recibido`, `en_revision`, `espera_informacion`, `listo_para_entrega`, `entregado`, `rechazado`, `cancelado`. Finales: entregado, rechazado, cancelado.
2. Ciclo de corrección: *en revisión → espera de información* (control escolar indica qué falta) y *espera → en revisión* (lo completa el propio solicitante). Así un dato faltante no obliga a rechazar.
3. **El permiso se define por transición (origen → destino)**, no por estado destino, porque a *en revisión* se llega por dos caminos con actores distintos.
4. Cambio en BD por **migración nueva** (`…000500`), que renombra `listo` → `listo_para_entrega` en datos e historial y agrega `CHECK` también al historial. No se edita la migración anterior salvo para fijar sus valores escritos (ya no lee el enum).
5. Cancelación **provisional (P17)**: desde recibido, en revisión y espera de información; solo control escolar; motivo opcional. Aislada en `EstadoTramite::cancelacionProvisional()` y `Rol::permisos()`.

## Alternativas consideradas
- **Rechazar cuando falta un dato** (versión de 5): obliga al alumno a iniciar otro trámite y otro folio, y distorsiona la tasa de rechazo.
- **Editar la migración original**: más corto, pero rompe cualquier base ya migrada (otra PC, CI con caché, producción futura).
- **Permiso por estado destino** (versión anterior): no distingue al alumno que completa del personal que toma el trámite.

## Consecuencias
- 3 permisos nuevos: `tramites.pedir_informacion`, `tramites.completar_informacion`, `tramites.cancelar`. Hay que correr `RolesPermisosSeeder` (el despliegue ya lo hace).
- Indicadores: el tiempo de validación descuenta la espera del alumno; nuevos KPI de espera y cancelación (doc 10).
- M3 debe mostrar al alumno *qué falta* (motivo de la transición a espera) y ofrecerle completar.
- La reversa de la migración se niega si ya hay trámites en estados nuevos.
