<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Módulo de seguridad y trazabilidad (doc 14, punto 15).
 * Bitácoras particionadas por mes (PostgreSQL) para que crezcan sin degradar la VM (ADR-006):
 * borrar un mes = soltar su partición. Sin FK a users: la bitácora debe sobrevivir a cualquier cambio.
 */
return new class extends Migration
{
    private const TABLAS = ['bitacora_autenticacion', 'bitacora_accesos', 'bitacora_cambios'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION crear_particion_mensual(tabla text, mes date) RETURNS text
LANGUAGE plpgsql AS $$
DECLARE
    inicio date := date_trunc('month', mes)::date;
    fin    date := (date_trunc('month', mes) + interval '1 month')::date;
    nombre text := tabla || '_' || to_char(inicio, 'YYYY_MM');
BEGIN
    IF to_regclass(nombre) IS NULL THEN
        EXECUTE format('CREATE TABLE %I PARTITION OF %I FOR VALUES FROM (%L) TO (%L)', nombre, tabla, inicio, fin);
    END IF;
    RETURN nombre;
END $$;

CREATE TABLE bitacora_autenticacion (
    id          bigint GENERATED ALWAYS AS IDENTITY,
    usuario_id  bigint NULL,
    correo      varchar(255) NULL,
    evento      varchar(20) NOT NULL CHECK (evento IN ('login_ok','login_fallido','logout','bloqueo','password_reset','password_cambio','2fa_ok','2fa_fallido')),
    ip          inet NULL,
    agente      varchar(255) NULL,
    created_at  timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (id, created_at)
) PARTITION BY RANGE (created_at);
CREATE INDEX bitacora_autenticacion_usuario_idx ON bitacora_autenticacion (usuario_id, created_at);
CREATE INDEX bitacora_autenticacion_ip_idx ON bitacora_autenticacion (ip, created_at);

CREATE TABLE bitacora_accesos (
    id            bigint GENERATED ALWAYS AS IDENTITY,
    usuario_id    bigint NULL,
    rol           varchar(30) NULL,
    accion        varchar(40) NOT NULL,
    recurso_tipo  varchar(40) NULL,
    recurso_id    bigint NULL,
    ruta          varchar(255) NULL,
    metodo        varchar(7) NULL,
    ip            inet NULL,
    created_at    timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (id, created_at)
) PARTITION BY RANGE (created_at);
CREATE INDEX bitacora_accesos_usuario_idx ON bitacora_accesos (usuario_id, created_at);
CREATE INDEX bitacora_accesos_recurso_idx ON bitacora_accesos (recurso_tipo, recurso_id);

CREATE TABLE bitacora_cambios (
    id          bigint GENERATED ALWAYS AS IDENTITY,
    usuario_id  bigint NULL,
    entidad     varchar(60) NOT NULL,
    entidad_id  bigint NULL,
    operacion   varchar(10) NOT NULL CHECK (operacion IN ('crear','actualizar','eliminar')),
    cambios     jsonb NULL,
    motivo      text NULL,
    ip          inet NULL,
    created_at  timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (id, created_at)
) PARTITION BY RANGE (created_at);
CREATE INDEX bitacora_cambios_entidad_idx ON bitacora_cambios (entidad, entidad_id);
CREATE INDEX bitacora_cambios_usuario_idx ON bitacora_cambios (usuario_id, created_at);
SQL);

        foreach (self::TABLAS as $tabla) {
            // Partición por defecto: nunca se pierde un registro aunque falte la del mes.
            DB::statement("CREATE TABLE {$tabla}_default PARTITION OF {$tabla} DEFAULT");
            DB::select('SELECT crear_particion_mensual(?, CURRENT_DATE)', [$tabla]);
            DB::select("SELECT crear_particion_mensual(?, (CURRENT_DATE + interval '1 month')::date)", [$tabla]);
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            DB::statement("DROP TABLE IF EXISTS {$tabla} CASCADE");
        }
        DB::statement('DROP FUNCTION IF EXISTS crear_particion_mensual(text, date)');
    }
};
