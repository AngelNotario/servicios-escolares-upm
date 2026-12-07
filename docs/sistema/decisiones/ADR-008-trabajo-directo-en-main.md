# ADR-008 · Trabajo directo en `main`

- **Estado:** Aceptada (decisión del residente; contrasta con la guía de DII de ramas y PR revisado)
- **Fecha:** 2026-12-07
- **Decide:** residente (Ángel Eduardo Notario Posadas)

## Contexto
Desde noviembre de 2026 un solo residente desarrolla los cuatro módulos, así que no hay otra persona del equipo que revise
cada PR. Las ramas apiladas (`feat/modulos-1-y-3-alumno` → `feat/academico-indicadores-bitacora`) y los PR #1 y #2 abiertos
hacían que lo visible en `main` y en el sitio de pruebas no coincidiera con lo desarrollado.

## Decisión
- Se integraron las ramas y los PR #1 y #2 en `main` (07/12/2026) y desde entonces **se trabaja directo en `main`**.
- Como `main` se despliega solo en ≤ 3 minutos, **solo se sube trabajo verificado**: pruebas completas, Pint y Larastan
  limpios, migración probada desde cero y recorrido de las pantallas afectadas.
- Cada commit describe qué cambió y por qué; las integraciones y decisiones se siguen documentando en `docs/sistema/`.
- Si DII o el asesor piden volver a ramas con PR, se retoma el flujo de `11-convenciones.md` sin cambios de código.

## Consecuencias
- Lo que se ve en el sitio de pruebas es lo último desarrollado.
- No hay revisión por pares previa; la red de seguridad son las pruebas, el *smoke test* del despliegue y su reversión automática.
