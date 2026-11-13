# S2-01 · Contenedor (CT LXC) en Proxmox para la app

**Lo ejecuta:** DII (acceso a Proxmox). **Prepara y acompaña:** residentes.
**Estado:** runbook listo, pendiente de ejecutar con DII.

## Especificación propuesta
| Concepto | Valor | Nota |
|---|---|---|
| Plantilla | Debian 13 (trixie) | Trae PHP 8.4 y PostgreSQL 17 en repos oficiales, sin repos de terceros |
| Tipo | LXC **sin privilegios** (`unprivileged=1`) | Aislamiento |
| Hostname | `servicios-escolares` | |
| vCPU / RAM / swap | 2 / 4 GB / 1 GB | Ajustar con uso real |
| Disco | 30 GB | App + `storage/app/private` (expedientes) |
| Red | VLAN interna de servidores; IP fija | Sin IP pública: el proxy institucional publica el sitio (S2-02) |
| Arranque | `onboot=1` | |
| Respaldos | Incluido en la tarea de respaldo de Proxmox (snapshot diario) | Además del `pg_dump` de S2-03 |

> Si DII prefiere la BD en su servidor PostgreSQL existente, este CT solo lleva la app y S2-03 se aplica en ese servidor.

## Comandos (en el nodo Proxmox, ajustar ID/almacenamiento/red)
```bash
pveam update && pveam available | grep debian-13
pct create 240 local:vztmpl/debian-13-standard_13.*_amd64.tar.zst \
  --hostname servicios-escolares --unprivileged 1 --features nesting=1 \
  --cores 2 --memory 4096 --swap 1024 --rootfs local-lvm:30 \
  --net0 name=eth0,bridge=vmbr0,tag=<VLAN>,ip=<IP>/<MASK>,gw=<GW> \
  --onboot 1
pct start 240
```

## Dentro del CT
```bash
apt update && apt full-upgrade -y
apt install -y nginx php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-intl \
  php8.4-zip php8.4-curl php8.4-gd php8.4-bcmath composer git unzip nodejs npm \
  unattended-upgrades fail2ban

# Usuario dedicado: dueño del código, sin shell de root
adduser --disabled-password --gecos "" servicios
mkdir -p /opt/servicios-escolares && chown servicios:servicios /opt/servicios-escolares
sudo -u servicios git clone <URL-del-repo> /opt/servicios-escolares/app

# PHP-FPM corre como «servicios»
sed -i 's/^user = www-data/user = servicios/; s/^group = www-data/group = servicios/' /etc/php/8.4/fpm/pool.d/www.conf
systemctl restart php8.4-fpm

# Actualizaciones de seguridad automáticas
dpkg-reconfigure -plow unattended-upgrades
```
Node: Debian 13 trae Node 20 (suficiente para Vite 8). Verificar con `node -v`.

## Firewall
En Proxmox (Datacenter → CT 240 → Firewall), política de entrada **DROP** y solo:
| Puerto | Origen | Para |
|---|---|---|
| 80/tcp | IP del proxy institucional | Tráfico web (TLS lo termina el proxy) |
| 22/tcp | Red de administración / VPN de DII | SSH |
Salida: 443 (GitHub, Packagist, npm), 5432 hacia el servidor de BD si es externo, 25/587 hacia el relay de correo institucional.

SSH solo con llave; `PermitRootLogin no`, `PasswordAuthentication no`.

## Verificación
- [ ] `php -v` → 8.4.x, `php -m | grep pdo_pgsql`
- [ ] `systemctl is-active php8.4-fpm nginx`
- [ ] Desde otra máquina de la red (no el proxy), `curl http://<IP>` **no** responde (firewall)
- [ ] `sudo -u servicios git -C /opt/servicios-escolares/app status`
