# S2-03 · Base y usuarios PostgreSQL con mínimos privilegios + respaldos

**Lo ejecuta:** DII (superusuario de BD). **Estado:** SQL probado en PostgreSQL 16 (2026-10-09).

## Usuarios
| Rol | Puede | Lo usa |
|---|---|---|
| `se_owner` | Dueño del esquema (DDL) | Solo `php artisan migrate --database=pgsql_migraciones` en el despliegue |
| `se_app` | SELECT / INSERT / UPDATE / DELETE. **Sin DDL.** En `tramite_historial` solo SELECT / INSERT | La aplicación (`DB_USERNAME`) |
| `se_lectura` | Solo SELECT | Reportes y consultas de DII |

## Pasos
1. Contraseñas largas generadas (`openssl rand -base64 24`), guardadas en el gestor de DII.
2. Crear roles y base: [`sql/s2-03-roles-produccion.sql`](sql/s2-03-roles-produccion.sql)
   ```bash
   psql -U postgres -v pass_owner='…' -v pass_app='…' -v pass_lectura='…' -f s2-03-roles-produccion.sql
   ```
3. Primer despliegue (migraciones con `se_owner`), luego bitácora de solo inserción:
   [`sql/s2-03-post-migracion.sql`](sql/s2-03-post-migracion.sql)
4. `.env` de producción:
   ```
   DB_DATABASE=servicios_escolares
   DB_USERNAME=se_app
   DB_PASSWORD=…
   DB_MIGRATION_USERNAME=se_owner
   DB_MIGRATION_PASSWORD=…
   ```
5. `pg_hba.conf`: permitir solo desde la IP del CT, con `scram-sha-256`:
   ```
   host  servicios_escolares  se_app,se_owner  <IP-del-CT>/32  scram-sha-256
   host  servicios_escolares  se_lectura       <red-DII>/24     scram-sha-256
   ```

Lo que se comprobó al probar el SQL: se puede correr dos veces sin error; `se_app` inserta y actualiza trámites pero **no** puede crear tablas ni modificar/borrar el historial; `se_lectura` lee pero no escribe.

## Respaldos
`/usr/local/bin/respaldo-servicios-escolares.sh` (en el servidor de BD, usuario `postgres`):
```bash
#!/usr/bin/env bash
set -euo pipefail
DESTINO=/var/backups/servicios-escolares
mkdir -p "$DESTINO"
ARCHIVO="$DESTINO/servicios_escolares_$(date +%F_%H%M).dump"
pg_dump -Fc -d servicios_escolares -f "$ARCHIVO"
pg_restore --list "$ARCHIVO" > /dev/null          # el archivo es legible
find "$DESTINO" -name '*.dump' -mtime +14 -delete  # 14 días de retención local
```
Cron: `30 2 * * * postgres /usr/local/bin/respaldo-servicios-escolares.sh`
Copia fuera del servidor: la que DII use para sus respaldos (NAS / Proxmox Backup Server).
Los archivos de `storage/app/private` (expedientes) se respaldan junto con el CT (S2-01).

**Prueba de restauración mensual** (si no se prueba, no es respaldo):
```bash
createdb -O se_owner prueba_restauracion
pg_restore -d prueba_restauracion /var/backups/servicios-escolares/<último>.dump
psql -d prueba_restauracion -c "select count(*) from tramites"
dropdb prueba_restauracion
```

## Verificación
- [ ] `psql -U se_app -d servicios_escolares -c "create table x(id int)"` → *permission denied*
- [ ] `php artisan migrate --database=pgsql_migraciones --pretend` funciona en el CT
- [ ] Existe al menos un `.dump` y se restauró una vez
