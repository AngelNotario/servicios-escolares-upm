-- Base local de desarrollo y de pruebas (docs/12-entorno-local.md).
-- Uso: psql -U postgres -h 127.0.0.1 -v pass=TU_CONTRASENA -f scripts/crear-bd-local.sql
-- Es idempotente: se puede correr varias veces.

SELECT format('CREATE ROLE se_app LOGIN PASSWORD %L', :'pass')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'se_app') \gexec

SELECT format('ALTER ROLE se_app PASSWORD %L', :'pass') \gexec

SELECT 'CREATE DATABASE se_local OWNER se_app ENCODING ''UTF8'''
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'se_local') \gexec

SELECT 'CREATE DATABASE se_testing OWNER se_app ENCODING ''UTF8'''
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'se_testing') \gexec
