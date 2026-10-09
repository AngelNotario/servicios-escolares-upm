# S2-04 · CI y despliegue al CT desde `main`

## CI (`.github/workflows/ci.yml`) — listo
En cada push/PR a `main` y `develop`: Pint (`--test`), Larastan (nivel 5), `npm run build` y `php artisan test` contra **PostgreSQL 16** en un contenedor de servicio.
Regla: **CI verde antes de mergear**. Activar en GitHub → Settings → Branches → protección de `main` y `develop` con el check *CI / calidad-y-pruebas* obligatorio.

## Despliegue (`.github/workflows/deploy.yml`) — desactivado hasta que DII lo habilite
El CT no es accesible desde internet, así que GitHub no puede entrar por SSH. Se usa un **runner autoalojado** dentro del CT: es el CT el que se conecta a GitHub (solo salida 443), no hay que abrir puertos.

1. En GitHub → Settings → Actions → Runners → *New self-hosted runner* (Linux x64); copiar el token.
2. En el CT, como `servicios`:
   ```bash
   mkdir ~/actions-runner && cd ~/actions-runner
   # descargar la versión que indique GitHub en el paso 1
   ./config.sh --url https://github.com/<org>/<repo> --token <TOKEN> --labels servicios-escolares --unattended
   sudo ./svc.sh install servicios && sudo ./svc.sh start
   ```
3. El runner corre como `servicios` (dueño del código), así que no necesita `sudo`. Para recargar PHP-FPM tras desplegar no hace falta: `php artisan optimize` y el reinicio de colas bastan.
4. GitHub → Settings → Environments → `produccion` (con revisores obligatorios, p. ej. el asesor de DII).
5. GitHub → Settings → Variables → `DESPLIEGUE_HABILITADO = true`.

Flujo: merge a `main` → CI verde → workflow *Despliegue* → aprobación en el environment → `scripts/desplegar.sh <sha>`:
modo mantenimiento → checkout del commit exacto → `composer install --no-dev` → build → migraciones con `se_owner` → seeder de roles → `optimize` → arriba.

**Rollback:** volver a ejecutar el workflow con un commit anterior, o en el CT `scripts/desplegar.sh <sha-anterior>` (las migraciones no se revierten solas; si una migración es destructiva, planear su `down`).

## Repositorio
- Ramas: `main` (producción), `develop` (integración), `feature/<ID>-<slug>`.
- Remoto: crear el repo en GitHub (organización de DII o cuenta de residentes, **privado**) y:
  ```powershell
  git remote add origin https://github.com/<org>/servicios-escolares.git
  git push -u origin main develop
  ```
