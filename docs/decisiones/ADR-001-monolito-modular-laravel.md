# ADR-001 · Monolito modular en Laravel + PostgreSQL

- **Estado:** Propuesta (acordar con el equipo y DII)
- **Fecha:** 2026-10-09
- **Decide:** residentes + asesor DII

## Contexto
4 módulos desarrollados por varios residentes en remoto, 480 h cada uno, un solo CT en Proxmox para desplegar, y un área usuaria que necesita una sola aplicación.

## Decisión
Una aplicación Laravel (MVC, 3 capas) con una base PostgreSQL. Código separado por módulo en `app/Modules/<Modulo>` y un núcleo compartido en `app/Core`. Comunicación entre módulos por interfaces (`app/Core/Contracts`) y eventos. Front con Blade + Bootstrap 5 + JS (fetch).

## Alternativas consideradas
- **Microservicios / APIs separadas** — demasiada infraestructura para el equipo y el tiempo; un solo CT.
- **SPA (Vue/React) + API** — más curva y más piezas; Blade + fetch cubre las necesidades del back-office.
- **Laravel "plano" sin módulos** — más choques de código entre residentes y fronteras poco claras.
- **MongoDB** (trabajo relacionado 1) — los expedientes tienen estructura fija y relaciones; se prefiere integridad relacional.

## Consecuencias
- Un despliegue, una BD, transacciones reales entre módulos (folio + trámite + historial).
- Disciplina necesaria: no cruzar modelos entre módulos; cambios a `app/Core` por PR revisado.
- Se puede extraer un módulo después si hiciera falta, gracias a los contratos.
