# Requisitos de la máquina virtual (propuesta para DII)

**Para:** Departamento de Informática Institucional (DII), UPM
**De:** residentes del Sistema de Servicios Escolares
**Fecha:** 22/10/2026 · **Estado:** propuesta inicial; se ajustará con mediciones reales en el Sprint 3 (ADR-006)

## 1. Qué corre en la VM
Una sola VM en Proxmox (Linux) con todo el sistema:

| Componente | Función |
|---|---|
| nginx | Servidor web (detrás del proxy institucional que da HTTPS) |
| PHP 8.4-FPM + OPcache | Aplicación Laravel 13 |
| PostgreSQL 17 | Base de datos única del sistema (ADR-005) |
| cron (`schedule:run`) | Alertas diarias, métricas, particiones de bitácoras, colas |

Sin Redis ni otros servicios adicionales. La instalación se describe en el repositorio (Docker Compose, o script nativo si DII lo prefiere), así que la VM se puede rehacer o mover sin pasos manuales.

## 2. Recursos solicitados

| Recurso | Mínimo (pruebas / piloto) | Recomendado (producción) | Por qué |
|---|---|---|---|
| vCPU | 1 | **2** | Picos de pre-registro, reinscripción y captura de calificaciones |
| RAM | 2 GB | **4 GB** | PHP-FPM ~384 MB, PostgreSQL ~1 GB de caché, sistema operativo, margen |
| Disco del sistema y la base | 20 GB | **40 GB** SSD | Sistema operativo, aplicación, base de datos y bitácoras de 12 meses |
| Disco de archivos (expedientes y PDF) | 20 GB | **50 GB**, ampliable | Ver estimación abajo |
| Sistema operativo | Debian 13 o Ubuntu 24.04 LTS (64 bits) | ← | PHP 8.4 y PostgreSQL 17 en repositorios oficiales |

### Estimación de almacenamiento de archivos (supuestos a validar con el área)
- Documentos por aspirante: ~6 archivos de ~1 MB → **~6 MB por aspirante**.
- Documentos por trámite emitido: ~0.2 MB.
- Ejemplo con 1,500 aspirantes al año y 5,000 trámites: 9 GB + 1 GB ≈ **10 GB por año**.
- Con 50 GB alcanza para ~4 años. Hay que confirmar la matrícula real para ajustar.

## 3. Red

| Dirección | Puerto | Origen o destino | Uso |
|---|---|---|---|
| Entrada | 80/tcp | Solo el proxy institucional | Tráfico web (HTTPS lo termina el proxy) |
| Entrada | 22/tcp | Red de administración / VPN de DII | Administración por SSH |
| Salida | 443/tcp | GitHub, repositorios de paquetes | Despliegues y actualizaciones |
| Salida | 25/587 | Relevo de correo institucional | Notificaciones y alertas |

Subdominio propuesto: `servicios-escolares.upm.edu.mx`, con certificado en el proxy (runbook S2-02).

## 4. Respaldos
- Diario: `pg_dump` de la base más copia incremental del disco de archivos, retenidos 14 días en la VM.
- Copia fuera de la VM con la herramienta de respaldo de DII (por ejemplo, Proxmox Backup Server o almacenamiento en red).
- Espacio adicional para respaldos locales: ~2 veces el tamaño de la base. Se puede omitir si DII respalda la VM completa.
- Prueba de restauración mensual en otra VM (ADR-006).

## 5. Lo que necesitamos de DII
1. Confirmar los recursos y la plantilla de VM.
2. Confirmar si se permite Docker (P22); si no, usamos instalación nativa con script.
3. IP del proxy, subdominio y relevo de correo.
4. Acceso SSH para los residentes durante el desarrollo.
