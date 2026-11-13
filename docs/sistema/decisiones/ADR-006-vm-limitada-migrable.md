# ADR-006 · Despliegue en VM limitada (Proxmox) y fácilmente migrable

- **Estado:** Propuesta (confirmar recursos y si DII permite Docker, P21 y P22)
- **Fecha:** 2026-10-22
- **Decide:** residentes + DII

## Contexto
El sistema irá en una **máquina virtual con recursos limitados** dentro de Proxmox (Linux). Debe ser **fácil de mover** a otra VM u otro nodo. Esto reemplaza el supuesto de un contenedor LXC dedicado (runbook S2-01).

## Decisión
**Despliegue reproducible con Docker Compose**: todo el sistema se describe en archivos del repositorio y se mueve copiando el repo, el `.env` y un respaldo.

| Servicio | Imagen | Presupuesto de memoria | Nota |
|---|---|---|---|
| `app` | PHP 8.4-FPM Alpine + OPcache | 256–384 MB | `pm = ondemand`, 4–6 procesos máx. |
| `web` | nginx Alpine | 32 MB | Sirve `public/` y los assets compilados |
| `db` | PostgreSQL 17 Alpine | 512 MB | **Solo si DII no da servidor de BD**; parámetros ajustados a la RAM |
| `cron` | misma imagen que `app` | 64 MB | `schedule:run` cada minuto: alertas, colas, limpieza |

Meta inicial: **1 vCPU y 1–2 GB de RAM** con la base incluida; menos si la base es externa.

**Reglas de bajo consumo, obligatorias en el código:**
1. **Sin servicios extra.** No hay Redis ni Elasticsearch. Caché, sesiones y colas usan la base de datos o archivos, con un solo proceso programado.
2. **Producción optimizada:** `php artisan optimize` (config, rutas, vistas y eventos en caché), OPcache con `validate_timestamps=0` y `composer install --no-dev --classmap-authoritative`.
3. **Assets compilados** en el CI. En la VM no se instala Node.
4. **Consultas medidas:**
   - modo estricto (sin N+1);
   - índices para cada filtro de las bandejas;
   - paginación por cursor en listados grandes;
   - métricas desde vistas o tablas de resumen precalculadas por la tarea programada, no en vivo.
5. **Bitácoras ligeras** (doc 14): inserción simple, particionadas por mes y con retención configurable.
6. **Archivos** (expedientes y PDF) en un volumen o disco propio, comprimidos cuando aplique y fuera de la imagen.
7. **Respaldo único y portable:**
   - `pg_dump -Fc` más el volumen de archivos, con el script `scripts/respaldar.sh`;
   - la restauración en otra VM es `docker compose up -d` y luego `scripts/restaurar.sh`.

## Alternativas consideradas
- **Instalación nativa** (nginx, php-fpm y PostgreSQL en el sistema operativo): consume un poco menos, pero migrar requiere repetir la instalación a mano y depende de la versión de la distribución. Queda como **plan B**, con un script `scripts/instalar-nativo.sh` equivalente, si DII no permite Docker.
- **Kubernetes:** excesivo para una VM.
- **Plantilla de VM clonada en Proxmox:** útil para DII, pero no reemplaza tener la instalación descrita en el repositorio.

## Consecuencias
- El runbook S2-01 (LXC) queda reemplazado por `infra/despliegue-vm.md` (Sprint 3).
- El CI construye la imagen y la etiqueta con el commit; el despliegue usa esa imagen.
- Hay que medir el consumo real con datos de prueba antes de fijar los recursos con DII.
