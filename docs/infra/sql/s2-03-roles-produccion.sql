-- S2-03 · Base y usuarios PostgreSQL con mínimos privilegios (producción).
-- Ejecutar como superusuario en el servidor de BD:
--   psql -U postgres -v pass_owner='...' -v pass_app='...' -v pass_lectura='...' -f s2-03-roles-produccion.sql
-- Idempotente.
--
--   se_owner   dueño del esquema; SOLO para migraciones (DB_MIGRATION_USERNAME). No inicia sesión la app con él.
--   se_app     usuario con el que corre Laravel: SELECT/INSERT/UPDATE/DELETE, sin DDL.
--   se_lectura solo SELECT (reportes, respaldos lógicos, consultas de DII).

\set ON_ERROR_STOP on

SELECT format('CREATE ROLE se_owner LOGIN PASSWORD %L', :'pass_owner')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'se_owner') \gexec
SELECT format('CREATE ROLE se_app LOGIN PASSWORD %L CONNECTION LIMIT 50', :'pass_app')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'se_app') \gexec
SELECT format('CREATE ROLE se_lectura LOGIN PASSWORD %L CONNECTION LIMIT 5', :'pass_lectura')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'se_lectura') \gexec

SELECT 'CREATE DATABASE servicios_escolares OWNER se_owner ENCODING ''UTF8'' TEMPLATE template0'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'servicios_escolares') \gexec

\connect servicios_escolares

-- Nadie más que los roles del sistema se conecta ni crea objetos.
REVOKE ALL ON DATABASE servicios_escolares FROM PUBLIC;
GRANT CONNECT ON DATABASE servicios_escolares TO se_owner, se_app, se_lectura;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
ALTER SCHEMA public OWNER TO se_owner;
GRANT USAGE ON SCHEMA public TO se_app, se_lectura;

-- Privilegios sobre lo que ya existe…
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO se_app;
GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO se_app;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO se_lectura;

-- …y sobre lo que creen las migraciones futuras (las corre se_owner).
ALTER DEFAULT PRIVILEGES FOR ROLE se_owner IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO se_app;
ALTER DEFAULT PRIVILEGES FOR ROLE se_owner IN SCHEMA public
    GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO se_app;
ALTER DEFAULT PRIVILEGES FOR ROLE se_owner IN SCHEMA public
    GRANT SELECT ON TABLES TO se_lectura;

-- Tiempo máximo de consulta para la app y el usuario de lectura.
ALTER ROLE se_app SET statement_timeout = '30s';
ALTER ROLE se_lectura SET statement_timeout = '120s';
