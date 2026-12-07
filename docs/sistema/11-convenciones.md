# 11 · Convenciones

## Git
> **Desde el 07/12/2026 se trabaja directo en `main` (ADR-008).** Lo de abajo sobre ramas y PR queda como flujo de referencia si DII o el asesor piden retomarlo.

- Ramas: `main` (protegida, despliega), `develop` (integración), `feature/<ID-notion>-<slug>` → `feature/S3-02-motor-reglas`, `fix/<slug>`.
- Commits (Conventional Commits en español): `feat(validacion): motor de reglas académicas [S3-02]`, `fix(core): ...`, `test(documentos): ...`, `docs: ...`.
- PR pequeño (< 400 líneas), descripción con tarea Notion, capturas si hay UI. **CI verde antes de mergear.** Cambios en `app/Core` los revisan ambos residentes.

## Código
- PSR-12 vía **Laravel Pint**; **Larastan** sin errores en el nivel acordado.
- Nombres de dominio en español (`Tramite`, `validarDocumento`), términos técnicos de Laravel en inglés (`Controller`, `Request`, `Policy`).
- Controladores delgados; lógica en Services; validación de entrada en FormRequests; autorización en Policies.
- Nada de SQL concatenado; Eloquent / Query Builder con bindings.
- Fechas en `America/Mexico_City`; guardar `timestamptz`.
- Textos de UI en español; mensajes de validación en `lang/es`.

## Front
- Blade + componentes; Bootstrap 5 por Vite; JS en módulos ES (`resources/js/modules/*.js`).
- `fetch` siempre por `lib/http.js` (agrega CSRF, maneja 422/403/500).
- Accesible: labels, contraste, navegación por teclado.

## Pruebas
- Toda regla de negocio, transición de estado, cálculo de folio, emisión/verificación y KPI tiene prueba.
- Pruebas de Feature con PostgreSQL real (no SQLite) para que se comporten igual que producción.

## Definición de terminado (DoD)
1. Cumple criterios de aceptación de la tarea Notion.
2. Pruebas escritas y pasando; Pint y Larastan limpios.
3. Autorización revisada (Policy/permiso).
4. Docs actualizados (`docs/` y checkbox en `03-plan-desarrollo.md`).
5. PR revisado y mergeado; tarea Notion en "Hecho".
