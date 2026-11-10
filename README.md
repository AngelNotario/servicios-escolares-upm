# Servicios Escolares — entorno de pruebas

CT 100 `escolares.upm.edu.mx` (192.168.50.253) · Debian 12 · Docker Compose.

Laravel 13 (PHP 8.3-FPM) + Caddy + PostgreSQL 16 + worker de colas
+ scheduler, todo en contenedores. El código vive en `./src` y se monta dentro de
los contenedores, así que los cambios se ven sin reconstruir la imagen.

## Arranque

```bash
make up        # construye la imagen y levanta todo
make ps        # estado
make logs      # logs en vivo
```

## Cómo se entra

Hay **dos caminos** al mismo sitio, y ambos piden usuario y contraseña
(basic auth de Caddy):

| Camino | URL | TLS | Para quién |
|---|---|---|---|
| Público | `https://escolares.upm.edu.mx` | Cloudflare (válido) | alumnos y personal, desde cualquier red |
| Interno | `https://escolares.upm.edu.mx` resolviendo a `.253` | CA local de Caddy | LAN del campus y túnel WireGuard |

El camino público llega por el **Cloudflare Tunnel del CT 221** (`http://192.168.50.253:80`,
sin TLS en el tramo interno). El camino interno usa el vhost `:443` con `tls internal`.

```bash
make ca        # deja ./caddy-root.crt para instalar en los equipos del campus
```

⚠️ **Por IP no funciona**: `https://192.168.50.253` responde
`tlsv1 alert internal error`, porque `tls internal` no emite certificados para
direcciones IP. Siempre hay que entrar por el nombre.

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
| `caddy` | caddy:2-alpine | 80 (origen del túnel) y 443 (TLS interno), basic auth |
| `app` | escolares/app:dev | PHP 8.3-FPM con pdo_pgsql, gd, intl, zip, bcmath |
| `queue` | escolares/app:dev | `queue:work` |
| `scheduler` | escolares/app:dev | `schedule:work` |
| `db` | postgres:16-alpine | volumen `pgdata`, sin puerto publicado |

## Credenciales

En `./.env` (compose) y `./src/.env` (Laravel). No se versionan.
El basic auth vive como hash bcrypt en `docker/caddy/Caddyfile`; la contraseña
en claro está en el vault (`servicios_escolares/panel_basicauth`). Para cambiarla:

```bash
docker compose exec caddy caddy hash-password --plaintext 'NUEVA'
# pegar el hash en el bloque basic_auth y:
docker compose restart caddy
```

Para quitar la protección (no recomendado con el sitio publicado): borrar el
bloque `basic_auth { ... }` del snippet `escolares_app` y reiniciar `caddy`.

## Red

WireGuard: el CT es peer del hub de CENTRAL (`wg-sitios`, 192.168.55.0/24) con
la dirección `192.168.55.6`. El túnel está en el propio CT (`wg0`, systemd), no
en un contenedor, para que sobreviva a `docker compose down`.

DNS: `escolares.upm.edu.mx` está como registro A estático en CENTRAL
(`192.168.50.253`) para la LAN, y como CNAME al túnel en Cloudflare para internet.

## Respaldo

Snapshot inicial del CT y job en PBS (CT 120) — ver la ficha del CT en la KB.
