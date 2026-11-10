# Servicios Escolares — entorno de pruebas

CT 100 `escolares.upm.net` (192.168.50.253) · Debian 12 · Docker Compose.

Laravel 13 (PHP 8.3-FPM) + Caddy (TLS interno) + PostgreSQL 16 + worker de colas
+ scheduler, todo en contenedores. El código vive en `./src` y se monta dentro de
los contenedores, así que los cambios se ven sin reconstruir la imagen.

## Arranque

```bash
make up        # construye la imagen y levanta todo
make ps        # estado
make logs      # logs en vivo
```

Abre `https://escolares.upm.net` (o `https://192.168.50.253`). El certificado lo
firma la CA local de Caddy: en el primer arranque hay que instalar el raíz en el
equipo cliente:

```bash
make ca        # deja ./caddy-root.crt
```

## Comandos habituales

| Comando | Qué hace |
|---|---|
| `make artisan CMD="route:list"` | ejecuta artisan |
| `make migrate` | migraciones |
| `make fresh` | recrea la base (borra datos) |
| `make psql` | consola de PostgreSQL |
| `make shell` | shell en el contenedor PHP |
| `make assets` | compila CSS/JS con Vite |
| `make db-backup` | `pg_dump` comprimido en `./backups` |

## Servicios

| Servicio | Imagen | Notas |
|---|---|---|
| `caddy` | caddy:2-alpine | 80/443, TLS interno para `escolares.upm.net` |
| `app` | escolares/app:dev | PHP 8.3-FPM con pdo_pgsql, gd, intl, zip, bcmath |
| `queue` | escolares/app:dev | `queue:work` |
| `scheduler` | escolares/app:dev | `schedule:work` |
| `db` | postgres:16-alpine | volumen `pgdata`, sin puerto publicado |

## Credenciales

En `./.env` (compose) y `./src/.env` (Laravel). No se versionan.

## Red

WireGuard: el CT es peer del hub de CENTRAL (`wg-sitios`, 192.168.55.0/24) con
la dirección `192.168.55.6`. El túnel está en el propio CT (`wg0`, systemd), no
en un contenedor, para que sobreviva a `docker compose down`.

## Respaldo

Snapshot inicial del CT y job en PBS (CT 120) — ver la ficha del CT en la KB.
