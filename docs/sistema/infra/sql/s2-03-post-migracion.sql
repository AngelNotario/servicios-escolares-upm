-- S2-03 · Ejecutar como se_owner DESPUÉS de cada despliegue con migraciones (lo hace scripts/desplegar.sh
-- si se agrega; por ahora manual). Convierte el historial en bitácora de solo inserción para la app.
--   psql -U se_owner -d servicios_escolares -f s2-03-post-migracion.sql

\set ON_ERROR_STOP on

REVOKE UPDATE, DELETE, TRUNCATE ON tramite_historial FROM se_app;
GRANT SELECT, INSERT ON tramite_historial TO se_app;
