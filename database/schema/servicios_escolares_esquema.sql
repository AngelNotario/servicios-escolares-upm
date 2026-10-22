--
-- PostgreSQL database dump
--

\restrict c8OHGfCxaIkDfYl7cx9s8Haq5nrL8AiIoHhSDdBGGkczFpVGUcJIbeklCTrdhUP

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: crear_particion_mensual(text, date); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.crear_particion_mensual(tabla text, mes date) RETURNS text
    LANGUAGE plpgsql
    AS $$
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


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: actas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.actas (
    id bigint NOT NULL,
    grupo_id bigint NOT NULL,
    tipo character varying(15) DEFAULT 'ordinaria'::character varying NOT NULL,
    estado character varying(10) DEFAULT 'abierta'::character varying NOT NULL,
    cerrada_por bigint,
    cerrada_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT actas_cierre_check CHECK ((((estado)::text <> 'cerrada'::text) OR ((cerrada_por IS NOT NULL) AND (cerrada_at IS NOT NULL)))),
    CONSTRAINT actas_estado_check CHECK (((estado)::text = ANY ((ARRAY['abierta'::character varying, 'cerrada'::character varying])::text[]))),
    CONSTRAINT actas_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['ordinaria'::character varying, 'regularizacion'::character varying, 'extraordinario'::character varying])::text[])))
);


--
-- Name: actas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.actas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: actas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.actas_id_seq OWNED BY public.actas.id;


--
-- Name: alertas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.alertas (
    id bigint NOT NULL,
    tipo character varying(40) NOT NULL,
    severidad character varying(10) DEFAULT 'aviso'::character varying NOT NULL,
    persona_id bigint,
    alumno_id bigint,
    periodo_id bigint,
    referencia_tipo character varying(40),
    referencia_id bigint,
    mensaje character varying(500) NOT NULL,
    estado character varying(12) DEFAULT 'abierta'::character varying NOT NULL,
    clave_unica character varying(150) NOT NULL,
    atendida_por bigint,
    atendida_at timestamp(0) with time zone,
    nota_atencion text,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT alertas_atencion_check CHECK ((((estado)::text = 'abierta'::text) OR ((atendida_por IS NOT NULL) AND (atendida_at IS NOT NULL)))),
    CONSTRAINT alertas_estado_check CHECK (((estado)::text = ANY ((ARRAY['abierta'::character varying, 'atendida'::character varying, 'descartada'::character varying])::text[]))),
    CONSTRAINT alertas_severidad_check CHECK (((severidad)::text = ANY ((ARRAY['info'::character varying, 'aviso'::character varying, 'critica'::character varying])::text[]))),
    CONSTRAINT alertas_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['inscripcion_incompleta'::character varying, 'reinscripcion_incompleta'::character varying, 'acta_sin_cerrar'::character varying, 'regularizacion_por_vencer'::character varying, 'recuperacion_por_vencer'::character varying, 'riesgo_academico'::character varying, 'reprobacion_acumulada'::character varying, 'certificado_sospechoso'::character varying, 'intentos_acceso'::character varying])::text[])))
);


--
-- Name: COLUMN alertas.clave_unica; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.alertas.clave_unica IS 'tipo:referencia:periodo — evita duplicados al reejecutar';


--
-- Name: alertas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.alertas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: alertas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.alertas_id_seq OWNED BY public.alertas.id;


--
-- Name: alumnos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.alumnos (
    id bigint NOT NULL,
    persona_id bigint NOT NULL,
    matricula character varying(20) NOT NULL,
    carrera_id bigint NOT NULL,
    plan_estudio_id bigint NOT NULL,
    modalidad_id bigint NOT NULL,
    sede_externa_id bigint,
    periodo_ingreso_id bigint NOT NULL,
    cuatrimestre_actual smallint DEFAULT '1'::smallint NOT NULL,
    estatus character varying(20) DEFAULT 'activo'::character varying NOT NULL,
    situacion_academica character varying(25) DEFAULT 'regular'::character varying NOT NULL,
    creditos_acumulados numeric(7,2) DEFAULT '0'::numeric NOT NULL,
    reprobadas_acumuladas smallint DEFAULT '0'::smallint NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT alumnos_contadores_check CHECK (((creditos_acumulados >= (0)::numeric) AND (cuatrimestre_actual > 0))),
    CONSTRAINT alumnos_estatus_check CHECK (((estatus)::text = ANY ((ARRAY['activo'::character varying, 'baja_temporal'::character varying, 'baja_definitiva'::character varying, 'egresado'::character varying, 'titulado'::character varying])::text[]))),
    CONSTRAINT alumnos_situacion_check CHECK (((situacion_academica)::text = ANY ((ARRAY['regular'::character varying, 'irregular'::character varying, 'en_riesgo'::character varying, 'reprobacion_acumulada'::character varying, 'repite_cuatrimestre'::character varying])::text[])))
);


--
-- Name: COLUMN alumnos.creditos_acumulados; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.alumnos.creditos_acumulados IS 'Caché; se recalcula al cerrar actas';


--
-- Name: COLUMN alumnos.reprobadas_acumuladas; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.alumnos.reprobadas_acumuladas IS 'Caché; regla de ≥ 4 (doc 13)';


--
-- Name: alumnos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.alumnos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: alumnos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.alumnos_id_seq OWNED BY public.alumnos.id;


--
-- Name: bitacora_accesos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_accesos (
    id bigint NOT NULL,
    usuario_id bigint,
    rol character varying(30),
    accion character varying(40) NOT NULL,
    recurso_tipo character varying(40),
    recurso_id bigint,
    ruta character varying(255),
    metodo character varying(7),
    ip inet,
    created_at timestamp with time zone DEFAULT now() NOT NULL
)
PARTITION BY RANGE (created_at);


--
-- Name: bitacora_accesos_2026_10; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_accesos_2026_10 (
    id bigint CONSTRAINT bitacora_accesos_id_not_null NOT NULL,
    usuario_id bigint,
    rol character varying(30),
    accion character varying(40) CONSTRAINT bitacora_accesos_accion_not_null NOT NULL,
    recurso_tipo character varying(40),
    recurso_id bigint,
    ruta character varying(255),
    metodo character varying(7),
    ip inet,
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_accesos_created_at_not_null NOT NULL
);


--
-- Name: bitacora_accesos_2026_11; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_accesos_2026_11 (
    id bigint CONSTRAINT bitacora_accesos_id_not_null NOT NULL,
    usuario_id bigint,
    rol character varying(30),
    accion character varying(40) CONSTRAINT bitacora_accesos_accion_not_null NOT NULL,
    recurso_tipo character varying(40),
    recurso_id bigint,
    ruta character varying(255),
    metodo character varying(7),
    ip inet,
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_accesos_created_at_not_null NOT NULL
);


--
-- Name: bitacora_accesos_default; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_accesos_default (
    id bigint CONSTRAINT bitacora_accesos_id_not_null NOT NULL,
    usuario_id bigint,
    rol character varying(30),
    accion character varying(40) CONSTRAINT bitacora_accesos_accion_not_null NOT NULL,
    recurso_tipo character varying(40),
    recurso_id bigint,
    ruta character varying(255),
    metodo character varying(7),
    ip inet,
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_accesos_created_at_not_null NOT NULL
);


--
-- Name: bitacora_accesos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.bitacora_accesos ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.bitacora_accesos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: bitacora_autenticacion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_autenticacion (
    id bigint NOT NULL,
    usuario_id bigint,
    correo character varying(255),
    evento character varying(20) NOT NULL,
    ip inet,
    agente character varying(255),
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT bitacora_autenticacion_evento_check CHECK (((evento)::text = ANY ((ARRAY['login_ok'::character varying, 'login_fallido'::character varying, 'logout'::character varying, 'bloqueo'::character varying, 'password_reset'::character varying, 'password_cambio'::character varying, '2fa_ok'::character varying, '2fa_fallido'::character varying])::text[])))
)
PARTITION BY RANGE (created_at);


--
-- Name: bitacora_autenticacion_2026_10; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_autenticacion_2026_10 (
    id bigint CONSTRAINT bitacora_autenticacion_id_not_null NOT NULL,
    usuario_id bigint,
    correo character varying(255),
    evento character varying(20) CONSTRAINT bitacora_autenticacion_evento_not_null NOT NULL,
    ip inet,
    agente character varying(255),
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_autenticacion_created_at_not_null NOT NULL,
    CONSTRAINT bitacora_autenticacion_evento_check CHECK (((evento)::text = ANY ((ARRAY['login_ok'::character varying, 'login_fallido'::character varying, 'logout'::character varying, 'bloqueo'::character varying, 'password_reset'::character varying, 'password_cambio'::character varying, '2fa_ok'::character varying, '2fa_fallido'::character varying])::text[])))
);


--
-- Name: bitacora_autenticacion_2026_11; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_autenticacion_2026_11 (
    id bigint CONSTRAINT bitacora_autenticacion_id_not_null NOT NULL,
    usuario_id bigint,
    correo character varying(255),
    evento character varying(20) CONSTRAINT bitacora_autenticacion_evento_not_null NOT NULL,
    ip inet,
    agente character varying(255),
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_autenticacion_created_at_not_null NOT NULL,
    CONSTRAINT bitacora_autenticacion_evento_check CHECK (((evento)::text = ANY ((ARRAY['login_ok'::character varying, 'login_fallido'::character varying, 'logout'::character varying, 'bloqueo'::character varying, 'password_reset'::character varying, 'password_cambio'::character varying, '2fa_ok'::character varying, '2fa_fallido'::character varying])::text[])))
);


--
-- Name: bitacora_autenticacion_default; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_autenticacion_default (
    id bigint CONSTRAINT bitacora_autenticacion_id_not_null NOT NULL,
    usuario_id bigint,
    correo character varying(255),
    evento character varying(20) CONSTRAINT bitacora_autenticacion_evento_not_null NOT NULL,
    ip inet,
    agente character varying(255),
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_autenticacion_created_at_not_null NOT NULL,
    CONSTRAINT bitacora_autenticacion_evento_check CHECK (((evento)::text = ANY ((ARRAY['login_ok'::character varying, 'login_fallido'::character varying, 'logout'::character varying, 'bloqueo'::character varying, 'password_reset'::character varying, 'password_cambio'::character varying, '2fa_ok'::character varying, '2fa_fallido'::character varying])::text[])))
);


--
-- Name: bitacora_autenticacion_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.bitacora_autenticacion ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.bitacora_autenticacion_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: bitacora_cambios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_cambios (
    id bigint NOT NULL,
    usuario_id bigint,
    entidad character varying(60) NOT NULL,
    entidad_id bigint,
    operacion character varying(10) NOT NULL,
    cambios jsonb,
    motivo text,
    ip inet,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT bitacora_cambios_operacion_check CHECK (((operacion)::text = ANY ((ARRAY['crear'::character varying, 'actualizar'::character varying, 'eliminar'::character varying])::text[])))
)
PARTITION BY RANGE (created_at);


--
-- Name: bitacora_cambios_2026_10; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_cambios_2026_10 (
    id bigint CONSTRAINT bitacora_cambios_id_not_null NOT NULL,
    usuario_id bigint,
    entidad character varying(60) CONSTRAINT bitacora_cambios_entidad_not_null NOT NULL,
    entidad_id bigint,
    operacion character varying(10) CONSTRAINT bitacora_cambios_operacion_not_null NOT NULL,
    cambios jsonb,
    motivo text,
    ip inet,
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_cambios_created_at_not_null NOT NULL,
    CONSTRAINT bitacora_cambios_operacion_check CHECK (((operacion)::text = ANY ((ARRAY['crear'::character varying, 'actualizar'::character varying, 'eliminar'::character varying])::text[])))
);


--
-- Name: bitacora_cambios_2026_11; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_cambios_2026_11 (
    id bigint CONSTRAINT bitacora_cambios_id_not_null NOT NULL,
    usuario_id bigint,
    entidad character varying(60) CONSTRAINT bitacora_cambios_entidad_not_null NOT NULL,
    entidad_id bigint,
    operacion character varying(10) CONSTRAINT bitacora_cambios_operacion_not_null NOT NULL,
    cambios jsonb,
    motivo text,
    ip inet,
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_cambios_created_at_not_null NOT NULL,
    CONSTRAINT bitacora_cambios_operacion_check CHECK (((operacion)::text = ANY ((ARRAY['crear'::character varying, 'actualizar'::character varying, 'eliminar'::character varying])::text[])))
);


--
-- Name: bitacora_cambios_default; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bitacora_cambios_default (
    id bigint CONSTRAINT bitacora_cambios_id_not_null NOT NULL,
    usuario_id bigint,
    entidad character varying(60) CONSTRAINT bitacora_cambios_entidad_not_null NOT NULL,
    entidad_id bigint,
    operacion character varying(10) CONSTRAINT bitacora_cambios_operacion_not_null NOT NULL,
    cambios jsonb,
    motivo text,
    ip inet,
    created_at timestamp with time zone DEFAULT now() CONSTRAINT bitacora_cambios_created_at_not_null NOT NULL,
    CONSTRAINT bitacora_cambios_operacion_check CHECK (((operacion)::text = ANY ((ARRAY['crear'::character varying, 'actualizar'::character varying, 'eliminar'::character varying])::text[])))
);


--
-- Name: bitacora_cambios_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.bitacora_cambios ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.bitacora_cambios_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: calificaciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.calificaciones (
    id bigint NOT NULL,
    acta_id bigint NOT NULL,
    inscripcion_materia_id bigint NOT NULL,
    calificacion numeric(5,2),
    no_presento boolean DEFAULT false NOT NULL,
    capturada_por bigint NOT NULL,
    capturada_ip inet,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT calificaciones_no_presento_check CHECK (((NOT no_presento) OR (calificacion IS NULL))),
    CONSTRAINT calificaciones_rango_check CHECK (((calificacion IS NULL) OR ((calificacion >= (0)::numeric) AND (calificacion <= (100)::numeric))))
);


--
-- Name: COLUMN calificaciones.calificacion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.calificaciones.calificacion IS 'NULL = no presentó';


--
-- Name: calificaciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.calificaciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: calificaciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.calificaciones_id_seq OWNED BY public.calificaciones.id;


--
-- Name: cambios_carrera; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cambios_carrera (
    id bigint NOT NULL,
    preregistro_id bigint NOT NULL,
    tramite_id bigint,
    carrera_origen_id bigint NOT NULL,
    carrera_destino_id bigint NOT NULL,
    modalidad_destino_id bigint,
    motivo text,
    estado character varying(15) DEFAULT 'solicitado'::character varying NOT NULL,
    resuelto_por bigint,
    resuelto_at timestamp(0) with time zone,
    motivo_resolucion text,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT cambios_carrera_distinta_check CHECK ((carrera_origen_id <> carrera_destino_id)),
    CONSTRAINT cambios_carrera_estado_check CHECK (((estado)::text = ANY ((ARRAY['solicitado'::character varying, 'aprobado'::character varying, 'rechazado'::character varying, 'cancelado'::character varying])::text[])))
);


--
-- Name: cambios_carrera_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cambios_carrera_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cambios_carrera_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cambios_carrera_id_seq OWNED BY public.cambios_carrera.id;


--
-- Name: carrera_modalidad; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.carrera_modalidad (
    carrera_id bigint NOT NULL,
    modalidad_id bigint NOT NULL
);


--
-- Name: carreras; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.carreras (
    id bigint NOT NULL,
    clave character varying(20) NOT NULL,
    nombre character varying(150) NOT NULL,
    nivel character varying(30) DEFAULT 'licenciatura'::character varying NOT NULL,
    activa boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: carreras_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.carreras_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: carreras_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.carreras_id_seq OWNED BY public.carreras.id;


--
-- Name: casos_academicos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.casos_academicos (
    id bigint NOT NULL,
    alumno_id bigint NOT NULL,
    periodo_id bigint NOT NULL,
    tipo character varying(25) NOT NULL,
    origen character varying(10) NOT NULL,
    abierto_por bigint,
    estado character varying(12) DEFAULT 'abierto'::character varying NOT NULL,
    resolucion character varying(30),
    condiciones text,
    resuelto_por bigint,
    resuelto_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT casos_estado_check CHECK (((estado)::text = ANY ((ARRAY['abierto'::character varying, 'en_revision'::character varying, 'resuelto'::character varying])::text[]))),
    CONSTRAINT casos_origen_check CHECK ((((origen)::text = ANY ((ARRAY['automatico'::character varying, 'manual'::character varying])::text[])) AND (((origen)::text = 'automatico'::text) OR (abierto_por IS NOT NULL)))),
    CONSTRAINT casos_resolucion_check CHECK ((((estado)::text <> 'resuelto'::text) OR ((resolucion IS NOT NULL) AND (resuelto_por IS NOT NULL) AND (resuelto_at IS NOT NULL)))),
    CONSTRAINT casos_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['reprobacion_acumulada'::character varying, 'riesgo'::character varying, 'recuperacion_vencida'::character varying, 'otro'::character varying])::text[])))
);


--
-- Name: COLUMN casos_academicos.resolucion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.casos_academicos.resolucion IS 'P30: repetir_cuatrimestre, baja, excepcion, otra';


--
-- Name: COLUMN casos_academicos.condiciones; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.casos_academicos.condiciones IS 'Condiciones para repetir cuatrimestre';


--
-- Name: casos_academicos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.casos_academicos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: casos_academicos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.casos_academicos_id_seq OWNED BY public.casos_academicos.id;


--
-- Name: certificados_bachillerato; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.certificados_bachillerato (
    id bigint NOT NULL,
    documento_id bigint NOT NULL,
    persona_id bigint NOT NULL,
    folio_certificado character varying(60),
    escuela_cct character varying(15),
    entidad character varying(60),
    fecha_emision date,
    promedio numeric(4,2),
    estado_verificacion character varying(20) DEFAULT 'pendiente'::character varying NOT NULL,
    metodo_verificacion character varying(30),
    referencia_externa character varying(120),
    verificado_por bigint,
    verificado_at timestamp(0) with time zone,
    observaciones text,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT certificados_estado_check CHECK (((estado_verificacion)::text = ANY ((ARRAY['pendiente'::character varying, 'verificado'::character varying, 'sospechoso'::character varying, 'falso'::character varying])::text[])))
);


--
-- Name: COLUMN certificados_bachillerato.metodo_verificacion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.certificados_bachillerato.metodo_verificacion IS 'qr_oficial, consulta_autoridad, modulo_externo, manual';


--
-- Name: COLUMN certificados_bachillerato.referencia_externa; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.certificados_bachillerato.referencia_externa IS 'Id del módulo externo antifraude (P23)';


--
-- Name: certificados_bachillerato_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.certificados_bachillerato_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: certificados_bachillerato_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.certificados_bachillerato_id_seq OWNED BY public.certificados_bachillerato.id;


--
-- Name: convocatoria_documentos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.convocatoria_documentos (
    convocatoria_id bigint NOT NULL,
    tipo_documento_id bigint NOT NULL,
    obligatorio boolean DEFAULT true NOT NULL,
    aplica_a character varying(10) DEFAULT 'todos'::character varying NOT NULL,
    CONSTRAINT convocatoria_documentos_aplica_check CHECK (((aplica_a)::text = ANY ((ARRAY['todos'::character varying, 'menores'::character varying, 'mayores'::character varying])::text[])))
);


--
-- Name: COLUMN convocatoria_documentos.aplica_a; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.convocatoria_documentos.aplica_a IS 'todos, menores, mayores (regla de edad, P28)';


--
-- Name: convocatorias; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.convocatorias (
    id bigint NOT NULL,
    periodo_id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    fecha_inicio date NOT NULL,
    fecha_fin date NOT NULL,
    activa boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT convocatorias_fechas_check CHECK ((fecha_fin >= fecha_inicio))
);


--
-- Name: convocatorias_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.convocatorias_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: convocatorias_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.convocatorias_id_seq OWNED BY public.convocatorias.id;


--
-- Name: correcciones_calificacion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.correcciones_calificacion (
    id bigint NOT NULL,
    calificacion_id bigint NOT NULL,
    valor_anterior numeric(5,2),
    valor_nuevo numeric(5,2),
    motivo text NOT NULL,
    estado character varying(12) DEFAULT 'solicitada'::character varying NOT NULL,
    solicitada_por bigint NOT NULL,
    autorizada_por bigint,
    resuelta_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT correcciones_autorizacion_check CHECK ((((estado)::text = 'solicitada'::text) OR ((autorizada_por IS NOT NULL) AND (resuelta_at IS NOT NULL)))),
    CONSTRAINT correcciones_estado_check CHECK (((estado)::text = ANY ((ARRAY['solicitada'::character varying, 'autorizada'::character varying, 'rechazada'::character varying])::text[])))
);


--
-- Name: correcciones_calificacion_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.correcciones_calificacion_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: correcciones_calificacion_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.correcciones_calificacion_id_seq OWNED BY public.correcciones_calificacion.id;


--
-- Name: documentos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.documentos (
    id bigint NOT NULL,
    uuid uuid NOT NULL,
    persona_id bigint NOT NULL,
    tipo_documento_id bigint NOT NULL,
    origen_tipo character varying(20) NOT NULL,
    origen_id bigint NOT NULL,
    ruta character varying(255) NOT NULL,
    mime character varying(60) NOT NULL,
    tamano integer NOT NULL,
    sha256 character(64) NOT NULL,
    estado character varying(15) DEFAULT 'pendiente'::character varying NOT NULL,
    subido_por bigint,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT documentos_estado_check CHECK (((estado)::text = ANY ((ARRAY['pendiente'::character varying, 'valido'::character varying, 'rechazado'::character varying])::text[]))),
    CONSTRAINT documentos_origen_check CHECK (((origen_tipo)::text = ANY ((ARRAY['preregistro'::character varying, 'registro'::character varying, 'reinscripcion'::character varying, 'tramite'::character varying])::text[]))),
    CONSTRAINT documentos_sha256_check CHECK ((sha256 ~ '^[0-9a-f]{64}$'::text))
);


--
-- Name: COLUMN documentos.origen_tipo; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.documentos.origen_tipo IS 'preregistro, registro, reinscripcion, tramite';


--
-- Name: COLUMN documentos.ruta; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.documentos.ruta IS 'Disco privado';


--
-- Name: documentos_emitidos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.documentos_emitidos (
    id bigint NOT NULL,
    codigo_verificacion uuid NOT NULL,
    tramite_id bigint NOT NULL,
    tipo character varying(40) NOT NULL,
    ruta character varying(255) NOT NULL,
    sha256 character(64) NOT NULL,
    emitido_por bigint NOT NULL,
    emitido_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    revocado_at timestamp(0) with time zone,
    motivo_revocacion text,
    CONSTRAINT documentos_emitidos_revocacion_check CHECK (((revocado_at IS NULL) OR (motivo_revocacion IS NOT NULL))),
    CONSTRAINT documentos_emitidos_sha256_check CHECK ((sha256 ~ '^[0-9a-f]{64}$'::text))
);


--
-- Name: documentos_emitidos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.documentos_emitidos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: documentos_emitidos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.documentos_emitidos_id_seq OWNED BY public.documentos_emitidos.id;


--
-- Name: documentos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.documentos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: documentos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.documentos_id_seq OWNED BY public.documentos.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection text NOT NULL,
    queue text NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: folio_consecutivos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.folio_consecutivos (
    anio smallint NOT NULL,
    ultimo integer DEFAULT 0 NOT NULL
);


--
-- Name: formato_generaciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.formato_generaciones (
    id bigint NOT NULL,
    formato_id bigint NOT NULL,
    periodo_id bigint,
    generado_por bigint NOT NULL,
    ruta character varying(255) NOT NULL,
    sha256 character(64) NOT NULL,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT formato_generaciones_sha256_check CHECK ((sha256 ~ '^[0-9a-f]{64}$'::text))
);


--
-- Name: formato_generaciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.formato_generaciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: formato_generaciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.formato_generaciones_id_seq OWNED BY public.formato_generaciones.id;


--
-- Name: formatos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.formatos (
    id bigint NOT NULL,
    clave character varying(30) NOT NULL,
    nombre character varying(150) NOT NULL,
    ciclo character varying(15) NOT NULL,
    version smallint DEFAULT '1'::smallint NOT NULL,
    definicion jsonb NOT NULL,
    vigente boolean DEFAULT false NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: COLUMN formatos.clave; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.formatos.clave IS 'p. ej. F911';


--
-- Name: COLUMN formatos.ciclo; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.formatos.ciclo IS 'p. ej. 2026-2027';


--
-- Name: COLUMN formatos.definicion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.formatos.definicion IS 'Secciones y campos → consulta o métrica que los llena';


--
-- Name: formatos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.formatos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: formatos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.formatos_id_seq OWNED BY public.formatos.id;


--
-- Name: grupos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.grupos (
    id bigint NOT NULL,
    periodo_id bigint NOT NULL,
    materia_id bigint NOT NULL,
    clave character varying(15) NOT NULL,
    docente_id bigint,
    modalidad_id bigint NOT NULL,
    sede_externa_id bigint,
    cupo smallint,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: grupos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.grupos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: grupos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.grupos_id_seq OWNED BY public.grupos.id;


--
-- Name: inscripciones_materia; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inscripciones_materia (
    id bigint NOT NULL,
    alumno_id bigint NOT NULL,
    grupo_id bigint NOT NULL,
    tipo character varying(15) DEFAULT 'ordinaria'::character varying NOT NULL,
    estado character varying(25) DEFAULT 'inscrita'::character varying NOT NULL,
    calificacion_final numeric(5,2),
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT inscripciones_materia_calificacion_check CHECK (((calificacion_final IS NULL) OR ((calificacion_final >= (0)::numeric) AND (calificacion_final <= (100)::numeric)))),
    CONSTRAINT inscripciones_materia_estado_check CHECK (((estado)::text = ANY ((ARRAY['inscrita'::character varying, 'en_curso'::character varying, 'acreditada'::character varying, 'no_acreditada'::character varying, 'regularizada'::character varying, 'extraordinario'::character varying, 'reprobada_definitiva'::character varying, 'baja'::character varying])::text[]))),
    CONSTRAINT inscripciones_materia_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['ordinaria'::character varying, 'recursamiento'::character varying])::text[])))
);


--
-- Name: inscripciones_materia_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inscripciones_materia_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inscripciones_materia_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inscripciones_materia_id_seq OWNED BY public.inscripciones_materia.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: materias; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.materias (
    id bigint NOT NULL,
    plan_estudio_id bigint NOT NULL,
    clave character varying(30) NOT NULL,
    nombre character varying(150) NOT NULL,
    cuatrimestre smallint NOT NULL,
    creditos numeric(5,2) NOT NULL,
    horas_teoria smallint DEFAULT '0'::smallint NOT NULL,
    horas_practica smallint DEFAULT '0'::smallint NOT NULL,
    en_sitio boolean DEFAULT false NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT materias_creditos_check CHECK ((creditos > (0)::numeric)),
    CONSTRAINT materias_cuatrimestre_check CHECK ((cuatrimestre > 0))
);


--
-- Name: COLUMN materias.en_sitio; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.materias.en_sitio IS 'Dual: se cursa en sede externa';


--
-- Name: materias_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.materias_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: materias_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.materias_id_seq OWNED BY public.materias.id;


--
-- Name: metricas_definiciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.metricas_definiciones (
    id bigint NOT NULL,
    clave character varying(60) NOT NULL,
    nombre character varying(150) NOT NULL,
    descripcion character varying(500) NOT NULL,
    formula character varying(500) NOT NULL,
    fuente character varying(255) NOT NULL,
    unidad character varying(20) NOT NULL,
    periodicidad character varying(15) NOT NULL,
    modulo character varying(30) NOT NULL,
    confirmada boolean DEFAULT false NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT metricas_periodicidad_check CHECK (((periodicidad)::text = ANY ((ARRAY['diaria'::character varying, 'semanal'::character varying, 'mensual'::character varying, 'por_periodo'::character varying])::text[])))
);


--
-- Name: COLUMN metricas_definiciones.fuente; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.metricas_definiciones.fuente IS 'Tablas de origen';


--
-- Name: COLUMN metricas_definiciones.confirmada; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.metricas_definiciones.confirmada IS 'P5: validada con el área';


--
-- Name: metricas_definiciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.metricas_definiciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: metricas_definiciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.metricas_definiciones_id_seq OWNED BY public.metricas_definiciones.id;


--
-- Name: metricas_valores; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.metricas_valores (
    id bigint NOT NULL,
    metrica_id bigint NOT NULL,
    periodo_id bigint,
    fecha date NOT NULL,
    dimension_clave character varying(120) DEFAULT 'total'::character varying NOT NULL,
    dimension jsonb,
    valor numeric(14,4) NOT NULL,
    calculado_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: COLUMN metricas_valores.dimension_clave; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.metricas_valores.dimension_clave IS 'p. ej. carrera=ISW;modalidad=dual';


--
-- Name: metricas_valores_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.metricas_valores_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: metricas_valores_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.metricas_valores_id_seq OWNED BY public.metricas_valores.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: modalidades; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.modalidades (
    id bigint NOT NULL,
    clave character varying(20) NOT NULL,
    nombre character varying(60) NOT NULL,
    requiere_sede_externa boolean DEFAULT false NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: COLUMN modalidades.requiere_sede_externa; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.modalidades.requiere_sede_externa IS 'Dual: materias en empresa o sitio';


--
-- Name: modalidades_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.modalidades_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: modalidades_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.modalidades_id_seq OWNED BY public.modalidades.id;


--
-- Name: model_has_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.model_has_permissions (
    permission_id bigint NOT NULL,
    model_type character varying(255) NOT NULL,
    model_id bigint NOT NULL
);


--
-- Name: model_has_roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.model_has_roles (
    role_id bigint NOT NULL,
    model_type character varying(255) NOT NULL,
    model_id bigint NOT NULL
);


--
-- Name: parametros_academicos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.parametros_academicos (
    id bigint NOT NULL,
    clave character varying(60) NOT NULL,
    tipo character varying(10) NOT NULL,
    valor character varying(255),
    plan_estudio_id bigint,
    vigente_desde_periodo_id bigint,
    vigente_hasta_periodo_id bigint,
    descripcion character varying(255) NOT NULL,
    confirmado boolean DEFAULT false NOT NULL,
    fuente character varying(120),
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT parametros_tipo_check CHECK (((tipo)::text = ANY ((ARRAY['entero'::character varying, 'decimal'::character varying, 'texto'::character varying, 'booleano'::character varying, 'fecha'::character varying])::text[])))
);


--
-- Name: COLUMN parametros_academicos.tipo; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.parametros_academicos.tipo IS 'entero, decimal, texto, booleano, fecha';


--
-- Name: COLUMN parametros_academicos.valor; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.parametros_academicos.valor IS 'NULL = aún no definido por el área';


--
-- Name: COLUMN parametros_academicos.confirmado; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.parametros_academicos.confirmado IS 'false = supuesto pendiente de validar con Servicios Escolares';


--
-- Name: COLUMN parametros_academicos.fuente; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.parametros_academicos.fuente IS 'Acta, visita o pregunta P# que lo sustenta';


--
-- Name: parametros_academicos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.parametros_academicos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: parametros_academicos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.parametros_academicos_id_seq OWNED BY public.parametros_academicos.id;


--
-- Name: passkeys; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.passkeys (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    credential_id character varying(255) NOT NULL,
    credential json NOT NULL,
    last_used_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: passkeys_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.passkeys_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: passkeys_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.passkeys_id_seq OWNED BY public.passkeys.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: periodos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.periodos (
    id bigint NOT NULL,
    clave character varying(20) NOT NULL,
    nombre character varying(60) NOT NULL,
    fecha_inicio date NOT NULL,
    fecha_fin date NOT NULL,
    inicio_registro date,
    fin_registro date,
    inicio_reinscripcion date,
    fin_reinscripcion date,
    inicio_captura date,
    fin_captura date,
    limite_regularizacion date,
    inicio_extraordinario date,
    fin_extraordinario date,
    estado character varying(15) DEFAULT 'planeado'::character varying NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT periodos_captura_check CHECK (((inicio_captura IS NULL) OR (fin_captura IS NULL) OR (fin_captura >= inicio_captura))),
    CONSTRAINT periodos_estado_check CHECK (((estado)::text = ANY ((ARRAY['planeado'::character varying, 'en_curso'::character varying, 'cerrado'::character varying])::text[]))),
    CONSTRAINT periodos_fechas_check CHECK ((fecha_fin > fecha_inicio)),
    CONSTRAINT periodos_registro_check CHECK (((inicio_registro IS NULL) OR (fin_registro IS NULL) OR (fin_registro >= inicio_registro))),
    CONSTRAINT periodos_reinscripcion_check CHECK (((inicio_reinscripcion IS NULL) OR (fin_reinscripcion IS NULL) OR (fin_reinscripcion >= inicio_reinscripcion)))
);


--
-- Name: COLUMN periodos.clave; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.periodos.clave IS 'TODO(levantamiento P14): formato oficial';


--
-- Name: COLUMN periodos.fin_registro; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.periodos.fin_registro IS 'Corte para la regla de edad (P28)';


--
-- Name: COLUMN periodos.limite_regularizacion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.periodos.limite_regularizacion IS 'Después pasa a extraordinario (P31)';


--
-- Name: periodos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.periodos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: periodos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.periodos_id_seq OWNED BY public.periodos.id;


--
-- Name: permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permissions (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    guard_name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.permissions_id_seq OWNED BY public.permissions.id;


--
-- Name: personas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personas (
    id bigint NOT NULL,
    uuid uuid NOT NULL,
    curp character varying(18),
    nombres character varying(100) NOT NULL,
    primer_apellido character varying(100) NOT NULL,
    segundo_apellido character varying(100),
    fecha_nacimiento date,
    sexo character varying(1),
    nacionalidad character varying(60),
    entidad_nacimiento character varying(60),
    municipio_residencia character varying(100),
    correo character varying(150),
    telefono character varying(20),
    hablante_lengua_indigena boolean,
    lengua_indigena character varying(60),
    con_discapacidad boolean,
    tipo_discapacidad character varying(100),
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT personas_curp_check CHECK (((curp IS NULL) OR ((curp)::text ~ '^[A-Z][AEIOUX][A-Z]{2}[0-9]{6}[HMX][A-Z]{5}[A-Z0-9][0-9]$'::text))),
    CONSTRAINT personas_sexo_check CHECK (((sexo IS NULL) OR ((sexo)::text = ANY ((ARRAY['H'::character varying, 'M'::character varying, 'X'::character varying])::text[]))))
);


--
-- Name: COLUMN personas.sexo; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.personas.sexo IS 'H, M, X (según catálogo del 911, P29)';


--
-- Name: personas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personas_id_seq OWNED BY public.personas.id;


--
-- Name: planes_estudio; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.planes_estudio (
    id bigint NOT NULL,
    carrera_id bigint NOT NULL,
    clave character varying(30) NOT NULL,
    nombre character varying(150) NOT NULL,
    vigente_desde date NOT NULL,
    vigente_hasta date,
    total_cuatrimestres smallint NOT NULL,
    total_creditos numeric(7,2) NOT NULL,
    activo boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT planes_estudio_totales_check CHECK (((total_cuatrimestres > 0) AND (total_creditos > (0)::numeric))),
    CONSTRAINT planes_estudio_vigencia_check CHECK (((vigente_hasta IS NULL) OR (vigente_hasta >= vigente_desde)))
);


--
-- Name: planes_estudio_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.planes_estudio_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: planes_estudio_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.planes_estudio_id_seq OWNED BY public.planes_estudio.id;


--
-- Name: preregistros; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.preregistros (
    id bigint NOT NULL,
    uuid uuid NOT NULL,
    folio character varying(20) NOT NULL,
    persona_id bigint NOT NULL,
    convocatoria_id bigint NOT NULL,
    carrera_id bigint NOT NULL,
    modalidad_id bigint NOT NULL,
    bachillerato_escuela character varying(150),
    bachillerato_cct character varying(15),
    bachillerato_entidad character varying(60),
    bachillerato_promedio numeric(4,2),
    bachillerato_anio_egreso smallint,
    estado character varying(15) DEFAULT 'borrador'::character varying NOT NULL,
    enviado_at timestamp(0) with time zone,
    resuelto_at timestamp(0) with time zone,
    resuelto_por bigint,
    motivo_resolucion text,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT preregistros_estado_check CHECK (((estado)::text = ANY ((ARRAY['borrador'::character varying, 'enviado'::character varying, 'en_revision'::character varying, 'aceptado'::character varying, 'rechazado'::character varying, 'cancelado'::character varying])::text[]))),
    CONSTRAINT preregistros_promedio_check CHECK (((bachillerato_promedio IS NULL) OR ((bachillerato_promedio >= (0)::numeric) AND (bachillerato_promedio <= (100)::numeric))))
);


--
-- Name: COLUMN preregistros.bachillerato_cct; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.preregistros.bachillerato_cct IS 'Clave de centro de trabajo SEP';


--
-- Name: preregistros_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.preregistros_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: preregistros_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.preregistros_id_seq OWNED BY public.preregistros.id;


--
-- Name: recuperaciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.recuperaciones (
    id bigint NOT NULL,
    alumno_id bigint NOT NULL,
    inscripcion_materia_id bigint NOT NULL,
    reinscripcion_id bigint,
    fecha_limite_inicio date NOT NULL,
    iniciada_at timestamp(0) with time zone,
    estado character varying(12) DEFAULT 'pendiente'::character varying NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT recuperaciones_estado_check CHECK (((estado)::text = ANY ((ARRAY['pendiente'::character varying, 'iniciada'::character varying, 'vencida'::character varying, 'completada'::character varying])::text[])))
);


--
-- Name: COLUMN recuperaciones.fecha_limite_inicio; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.recuperaciones.fecha_limite_inicio IS 'Reinscripción + X días (parámetro dias_max_inicio_recuperacion, P30)';


--
-- Name: recuperaciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.recuperaciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: recuperaciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.recuperaciones_id_seq OWNED BY public.recuperaciones.id;


--
-- Name: registros; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.registros (
    id bigint NOT NULL,
    uuid uuid NOT NULL,
    preregistro_id bigint NOT NULL,
    alumno_id bigint,
    periodo_id bigint NOT NULL,
    estado character varying(25) DEFAULT 'pendiente_documentos'::character varying NOT NULL,
    menor_al_corte boolean,
    fecha_corte_edad date,
    candado_certificado boolean DEFAULT true NOT NULL,
    completado_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT registros_completo_check CHECK ((((estado)::text <> 'completo'::text) OR ((alumno_id IS NOT NULL) AND (candado_certificado = false)))),
    CONSTRAINT registros_estado_check CHECK (((estado)::text = ANY ((ARRAY['pendiente_documentos'::character varying, 'en_validacion'::character varying, 'completo'::character varying, 'cancelado'::character varying])::text[])))
);


--
-- Name: COLUMN registros.menor_al_corte; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.registros.menor_al_corte IS 'Edad calculada a la fecha de corte del periodo (P28)';


--
-- Name: COLUMN registros.candado_certificado; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.registros.candado_certificado IS 'No se completa hasta verificar el certificado (punto 3)';


--
-- Name: registros_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.registros_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: registros_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.registros_id_seq OWNED BY public.registros.id;


--
-- Name: reinscripciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reinscripciones (
    id bigint NOT NULL,
    alumno_id bigint NOT NULL,
    periodo_id bigint NOT NULL,
    tramite_id bigint,
    cuatrimestre smallint NOT NULL,
    estado character varying(20) DEFAULT 'iniciada'::character varying NOT NULL,
    motivo_bloqueo text,
    completada_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT reinscripciones_estado_check CHECK (((estado)::text = ANY ((ARRAY['iniciada'::character varying, 'pendiente_documentos'::character varying, 'bloqueada'::character varying, 'completa'::character varying, 'cancelada'::character varying])::text[])))
);


--
-- Name: reinscripciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reinscripciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reinscripciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reinscripciones_id_seq OWNED BY public.reinscripciones.id;


--
-- Name: role_has_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.role_has_permissions (
    permission_id bigint NOT NULL,
    role_id bigint NOT NULL
);


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    guard_name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;


--
-- Name: sedes_externas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sedes_externas (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    rfc character varying(13),
    direccion character varying(255),
    responsable_nombre character varying(150),
    responsable_correo character varying(150),
    convenio_folio character varying(50),
    convenio_vigente_hasta date,
    activa boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: sedes_externas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sedes_externas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sedes_externas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sedes_externas_id_seq OWNED BY public.sedes_externas.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: situacion_academica_historial; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.situacion_academica_historial (
    id bigint NOT NULL,
    alumno_id bigint NOT NULL,
    periodo_id bigint,
    situacion_anterior character varying(25),
    situacion_nueva character varying(25) NOT NULL,
    origen character varying(10) NOT NULL,
    usuario_id bigint,
    motivo text,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT situacion_anterior_check CHECK (((situacion_anterior IS NULL) OR ((situacion_anterior)::text = ANY ((ARRAY['regular'::character varying, 'irregular'::character varying, 'en_riesgo'::character varying, 'reprobacion_acumulada'::character varying, 'repite_cuatrimestre'::character varying])::text[])))),
    CONSTRAINT situacion_nueva_check CHECK (((situacion_nueva)::text = ANY ((ARRAY['regular'::character varying, 'irregular'::character varying, 'en_riesgo'::character varying, 'reprobacion_acumulada'::character varying, 'repite_cuatrimestre'::character varying])::text[]))),
    CONSTRAINT situacion_origen_check CHECK ((((origen)::text = ANY ((ARRAY['automatico'::character varying, 'manual'::character varying])::text[])) AND (((origen)::text = 'automatico'::text) OR (usuario_id IS NOT NULL))))
);


--
-- Name: COLUMN situacion_academica_historial.origen; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.situacion_academica_historial.origen IS 'automatico, manual';


--
-- Name: situacion_academica_historial_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.situacion_academica_historial_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: situacion_academica_historial_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.situacion_academica_historial_id_seq OWNED BY public.situacion_academica_historial.id;


--
-- Name: tipos_documento; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tipos_documento (
    id bigint NOT NULL,
    clave character varying(30) NOT NULL,
    nombre character varying(120) NOT NULL,
    verificacion_sugerida character varying(20) DEFAULT 'manual'::character varying NOT NULL,
    activo boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT tipos_documento_verificacion_check CHECK (((verificacion_sugerida)::text = ANY ((ARRAY['curp'::character varying, 'codigo_barras'::character varying, 'qr'::character varying, 'manual'::character varying])::text[])))
);


--
-- Name: COLUMN tipos_documento.verificacion_sugerida; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.tipos_documento.verificacion_sugerida IS 'curp, codigo_barras, qr, manual';


--
-- Name: tipos_documento_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tipos_documento_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tipos_documento_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tipos_documento_id_seq OWNED BY public.tipos_documento.id;


--
-- Name: tipos_tramite; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tipos_tramite (
    id bigint NOT NULL,
    clave character varying(50) NOT NULL,
    nombre character varying(150) NOT NULL,
    eje character varying(20) NOT NULL,
    activo boolean DEFAULT true NOT NULL,
    dias_atencion smallint,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT tipos_tramite_eje_check CHECK (((eje)::text = ANY ((ARRAY['ingreso'::character varying, 'reinscripcion'::character varying, 'calificaciones'::character varying])::text[])))
);


--
-- Name: COLUMN tipos_tramite.dias_atencion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.tipos_tramite.dias_atencion IS 'Plazo objetivo en días hábiles; null = sin definir';


--
-- Name: tipos_tramite_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tipos_tramite_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tipos_tramite_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tipos_tramite_id_seq OWNED BY public.tipos_tramite.id;


--
-- Name: tramite_historial; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tramite_historial (
    id bigint NOT NULL,
    tramite_id bigint NOT NULL,
    estado_anterior character varying(20),
    estado_nuevo character varying(20) NOT NULL,
    usuario_id bigint NOT NULL,
    motivo text,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT tramite_historial_estado_anterior_check CHECK (((estado_anterior IS NULL) OR ((estado_anterior)::text = ANY ((ARRAY['recibido'::character varying, 'en_revision'::character varying, 'espera_informacion'::character varying, 'listo_para_entrega'::character varying, 'entregado'::character varying, 'rechazado'::character varying, 'cancelado'::character varying])::text[])))),
    CONSTRAINT tramite_historial_estado_nuevo_check CHECK (((estado_nuevo)::text = ANY ((ARRAY['recibido'::character varying, 'en_revision'::character varying, 'espera_informacion'::character varying, 'listo_para_entrega'::character varying, 'entregado'::character varying, 'rechazado'::character varying, 'cancelado'::character varying])::text[])))
);


--
-- Name: tramite_historial_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tramite_historial_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tramite_historial_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tramite_historial_id_seq OWNED BY public.tramite_historial.id;


--
-- Name: tramites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tramites (
    id bigint NOT NULL,
    uuid uuid NOT NULL,
    folio character varying(20) NOT NULL,
    tipo_tramite_id bigint NOT NULL,
    solicitante_id bigint NOT NULL,
    estado character varying(20) NOT NULL,
    periodo character varying(10),
    datos jsonb,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT tramites_estado_check CHECK (((estado)::text = ANY ((ARRAY['recibido'::character varying, 'en_revision'::character varying, 'espera_informacion'::character varying, 'listo_para_entrega'::character varying, 'entregado'::character varying, 'rechazado'::character varying, 'cancelado'::character varying])::text[])))
);


--
-- Name: COLUMN tramites.periodo; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.tramites.periodo IS 'TODO(levantamiento): formato del cuatrimestre';


--
-- Name: tramites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tramites_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tramites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tramites_id_seq OWNED BY public.tramites.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    two_factor_secret text,
    two_factor_recovery_codes text,
    two_factor_confirmed_at timestamp(0) without time zone,
    persona_id bigint,
    activo boolean DEFAULT true NOT NULL
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: verificaciones_documento; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.verificaciones_documento (
    id bigint NOT NULL,
    documento_id bigint NOT NULL,
    metodo character varying(20) NOT NULL,
    resultado character varying(15) NOT NULL,
    detalle jsonb,
    verificado_por bigint NOT NULL,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT verificaciones_metodo_check CHECK (((metodo)::text = ANY ((ARRAY['curp'::character varying, 'codigo_barras'::character varying, 'qr'::character varying, 'renapo'::character varying, 'modulo_externo'::character varying, 'manual'::character varying])::text[]))),
    CONSTRAINT verificaciones_resultado_check CHECK (((resultado)::text = ANY ((ARRAY['valido'::character varying, 'rechazado'::character varying, 'sospechoso'::character varying])::text[])))
);


--
-- Name: verificaciones_documento_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.verificaciones_documento_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: verificaciones_documento_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.verificaciones_documento_id_seq OWNED BY public.verificaciones_documento.id;


--
-- Name: bitacora_accesos_2026_10; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos ATTACH PARTITION public.bitacora_accesos_2026_10 FOR VALUES FROM ('2026-10-01 00:00:00-06') TO ('2026-11-01 00:00:00-06');


--
-- Name: bitacora_accesos_2026_11; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos ATTACH PARTITION public.bitacora_accesos_2026_11 FOR VALUES FROM ('2026-11-01 00:00:00-06') TO ('2026-12-01 00:00:00-06');


--
-- Name: bitacora_accesos_default; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos ATTACH PARTITION public.bitacora_accesos_default DEFAULT;


--
-- Name: bitacora_autenticacion_2026_10; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion ATTACH PARTITION public.bitacora_autenticacion_2026_10 FOR VALUES FROM ('2026-10-01 00:00:00-06') TO ('2026-11-01 00:00:00-06');


--
-- Name: bitacora_autenticacion_2026_11; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion ATTACH PARTITION public.bitacora_autenticacion_2026_11 FOR VALUES FROM ('2026-11-01 00:00:00-06') TO ('2026-12-01 00:00:00-06');


--
-- Name: bitacora_autenticacion_default; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion ATTACH PARTITION public.bitacora_autenticacion_default DEFAULT;


--
-- Name: bitacora_cambios_2026_10; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios ATTACH PARTITION public.bitacora_cambios_2026_10 FOR VALUES FROM ('2026-10-01 00:00:00-06') TO ('2026-11-01 00:00:00-06');


--
-- Name: bitacora_cambios_2026_11; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios ATTACH PARTITION public.bitacora_cambios_2026_11 FOR VALUES FROM ('2026-11-01 00:00:00-06') TO ('2026-12-01 00:00:00-06');


--
-- Name: bitacora_cambios_default; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios ATTACH PARTITION public.bitacora_cambios_default DEFAULT;


--
-- Name: actas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.actas ALTER COLUMN id SET DEFAULT nextval('public.actas_id_seq'::regclass);


--
-- Name: alertas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas ALTER COLUMN id SET DEFAULT nextval('public.alertas_id_seq'::regclass);


--
-- Name: alumnos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos ALTER COLUMN id SET DEFAULT nextval('public.alumnos_id_seq'::regclass);


--
-- Name: calificaciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.calificaciones ALTER COLUMN id SET DEFAULT nextval('public.calificaciones_id_seq'::regclass);


--
-- Name: cambios_carrera id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera ALTER COLUMN id SET DEFAULT nextval('public.cambios_carrera_id_seq'::regclass);


--
-- Name: carreras id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.carreras ALTER COLUMN id SET DEFAULT nextval('public.carreras_id_seq'::regclass);


--
-- Name: casos_academicos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.casos_academicos ALTER COLUMN id SET DEFAULT nextval('public.casos_academicos_id_seq'::regclass);


--
-- Name: certificados_bachillerato id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.certificados_bachillerato ALTER COLUMN id SET DEFAULT nextval('public.certificados_bachillerato_id_seq'::regclass);


--
-- Name: convocatorias id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convocatorias ALTER COLUMN id SET DEFAULT nextval('public.convocatorias_id_seq'::regclass);


--
-- Name: correcciones_calificacion id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.correcciones_calificacion ALTER COLUMN id SET DEFAULT nextval('public.correcciones_calificacion_id_seq'::regclass);


--
-- Name: documentos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos ALTER COLUMN id SET DEFAULT nextval('public.documentos_id_seq'::regclass);


--
-- Name: documentos_emitidos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos_emitidos ALTER COLUMN id SET DEFAULT nextval('public.documentos_emitidos_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: formato_generaciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formato_generaciones ALTER COLUMN id SET DEFAULT nextval('public.formato_generaciones_id_seq'::regclass);


--
-- Name: formatos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formatos ALTER COLUMN id SET DEFAULT nextval('public.formatos_id_seq'::regclass);


--
-- Name: grupos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos ALTER COLUMN id SET DEFAULT nextval('public.grupos_id_seq'::regclass);


--
-- Name: inscripciones_materia id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inscripciones_materia ALTER COLUMN id SET DEFAULT nextval('public.inscripciones_materia_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: materias id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.materias ALTER COLUMN id SET DEFAULT nextval('public.materias_id_seq'::regclass);


--
-- Name: metricas_definiciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_definiciones ALTER COLUMN id SET DEFAULT nextval('public.metricas_definiciones_id_seq'::regclass);


--
-- Name: metricas_valores id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_valores ALTER COLUMN id SET DEFAULT nextval('public.metricas_valores_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: modalidades id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.modalidades ALTER COLUMN id SET DEFAULT nextval('public.modalidades_id_seq'::regclass);


--
-- Name: parametros_academicos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.parametros_academicos ALTER COLUMN id SET DEFAULT nextval('public.parametros_academicos_id_seq'::regclass);


--
-- Name: passkeys id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passkeys ALTER COLUMN id SET DEFAULT nextval('public.passkeys_id_seq'::regclass);


--
-- Name: periodos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periodos ALTER COLUMN id SET DEFAULT nextval('public.periodos_id_seq'::regclass);


--
-- Name: permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions ALTER COLUMN id SET DEFAULT nextval('public.permissions_id_seq'::regclass);


--
-- Name: personas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas ALTER COLUMN id SET DEFAULT nextval('public.personas_id_seq'::regclass);


--
-- Name: planes_estudio id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.planes_estudio ALTER COLUMN id SET DEFAULT nextval('public.planes_estudio_id_seq'::regclass);


--
-- Name: preregistros id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros ALTER COLUMN id SET DEFAULT nextval('public.preregistros_id_seq'::regclass);


--
-- Name: recuperaciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recuperaciones ALTER COLUMN id SET DEFAULT nextval('public.recuperaciones_id_seq'::regclass);


--
-- Name: registros id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros ALTER COLUMN id SET DEFAULT nextval('public.registros_id_seq'::regclass);


--
-- Name: reinscripciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reinscripciones ALTER COLUMN id SET DEFAULT nextval('public.reinscripciones_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: sedes_externas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sedes_externas ALTER COLUMN id SET DEFAULT nextval('public.sedes_externas_id_seq'::regclass);


--
-- Name: situacion_academica_historial id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.situacion_academica_historial ALTER COLUMN id SET DEFAULT nextval('public.situacion_academica_historial_id_seq'::regclass);


--
-- Name: tipos_documento id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tipos_documento ALTER COLUMN id SET DEFAULT nextval('public.tipos_documento_id_seq'::regclass);


--
-- Name: tipos_tramite id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tipos_tramite ALTER COLUMN id SET DEFAULT nextval('public.tipos_tramite_id_seq'::regclass);


--
-- Name: tramite_historial id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramite_historial ALTER COLUMN id SET DEFAULT nextval('public.tramite_historial_id_seq'::regclass);


--
-- Name: tramites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramites ALTER COLUMN id SET DEFAULT nextval('public.tramites_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: verificaciones_documento id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.verificaciones_documento ALTER COLUMN id SET DEFAULT nextval('public.verificaciones_documento_id_seq'::regclass);


--
-- Name: actas actas_grupo_id_tipo_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.actas
    ADD CONSTRAINT actas_grupo_id_tipo_unique UNIQUE (grupo_id, tipo);


--
-- Name: actas actas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.actas
    ADD CONSTRAINT actas_pkey PRIMARY KEY (id);


--
-- Name: alertas alertas_clave_unica_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_clave_unica_unique UNIQUE (clave_unica);


--
-- Name: alertas alertas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_pkey PRIMARY KEY (id);


--
-- Name: alumnos alumnos_matricula_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_matricula_unique UNIQUE (matricula);


--
-- Name: alumnos alumnos_persona_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_persona_id_unique UNIQUE (persona_id);


--
-- Name: alumnos alumnos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_pkey PRIMARY KEY (id);


--
-- Name: bitacora_accesos bitacora_accesos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos
    ADD CONSTRAINT bitacora_accesos_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_accesos_2026_10 bitacora_accesos_2026_10_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos_2026_10
    ADD CONSTRAINT bitacora_accesos_2026_10_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_accesos_2026_11 bitacora_accesos_2026_11_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos_2026_11
    ADD CONSTRAINT bitacora_accesos_2026_11_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_accesos_default bitacora_accesos_default_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_accesos_default
    ADD CONSTRAINT bitacora_accesos_default_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_autenticacion bitacora_autenticacion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion
    ADD CONSTRAINT bitacora_autenticacion_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_autenticacion_2026_10 bitacora_autenticacion_2026_10_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion_2026_10
    ADD CONSTRAINT bitacora_autenticacion_2026_10_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_autenticacion_2026_11 bitacora_autenticacion_2026_11_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion_2026_11
    ADD CONSTRAINT bitacora_autenticacion_2026_11_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_autenticacion_default bitacora_autenticacion_default_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_autenticacion_default
    ADD CONSTRAINT bitacora_autenticacion_default_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_cambios bitacora_cambios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios
    ADD CONSTRAINT bitacora_cambios_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_cambios_2026_10 bitacora_cambios_2026_10_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios_2026_10
    ADD CONSTRAINT bitacora_cambios_2026_10_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_cambios_2026_11 bitacora_cambios_2026_11_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios_2026_11
    ADD CONSTRAINT bitacora_cambios_2026_11_pkey PRIMARY KEY (id, created_at);


--
-- Name: bitacora_cambios_default bitacora_cambios_default_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bitacora_cambios_default
    ADD CONSTRAINT bitacora_cambios_default_pkey PRIMARY KEY (id, created_at);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: calificaciones calificaciones_acta_id_inscripcion_materia_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.calificaciones
    ADD CONSTRAINT calificaciones_acta_id_inscripcion_materia_id_unique UNIQUE (acta_id, inscripcion_materia_id);


--
-- Name: calificaciones calificaciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.calificaciones
    ADD CONSTRAINT calificaciones_pkey PRIMARY KEY (id);


--
-- Name: cambios_carrera cambios_carrera_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_pkey PRIMARY KEY (id);


--
-- Name: carrera_modalidad carrera_modalidad_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.carrera_modalidad
    ADD CONSTRAINT carrera_modalidad_pkey PRIMARY KEY (carrera_id, modalidad_id);


--
-- Name: carreras carreras_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.carreras
    ADD CONSTRAINT carreras_clave_unique UNIQUE (clave);


--
-- Name: carreras carreras_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.carreras
    ADD CONSTRAINT carreras_pkey PRIMARY KEY (id);


--
-- Name: casos_academicos casos_academicos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.casos_academicos
    ADD CONSTRAINT casos_academicos_pkey PRIMARY KEY (id);


--
-- Name: certificados_bachillerato certificados_bachillerato_documento_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.certificados_bachillerato
    ADD CONSTRAINT certificados_bachillerato_documento_id_unique UNIQUE (documento_id);


--
-- Name: certificados_bachillerato certificados_bachillerato_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.certificados_bachillerato
    ADD CONSTRAINT certificados_bachillerato_pkey PRIMARY KEY (id);


--
-- Name: convocatoria_documentos convocatoria_documentos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convocatoria_documentos
    ADD CONSTRAINT convocatoria_documentos_pkey PRIMARY KEY (convocatoria_id, tipo_documento_id, aplica_a);


--
-- Name: convocatorias convocatorias_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convocatorias
    ADD CONSTRAINT convocatorias_pkey PRIMARY KEY (id);


--
-- Name: correcciones_calificacion correcciones_calificacion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.correcciones_calificacion
    ADD CONSTRAINT correcciones_calificacion_pkey PRIMARY KEY (id);


--
-- Name: documentos_emitidos documentos_emitidos_codigo_verificacion_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos_emitidos
    ADD CONSTRAINT documentos_emitidos_codigo_verificacion_unique UNIQUE (codigo_verificacion);


--
-- Name: documentos_emitidos documentos_emitidos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos_emitidos
    ADD CONSTRAINT documentos_emitidos_pkey PRIMARY KEY (id);


--
-- Name: documentos documentos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos
    ADD CONSTRAINT documentos_pkey PRIMARY KEY (id);


--
-- Name: documentos documentos_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos
    ADD CONSTRAINT documentos_uuid_unique UNIQUE (uuid);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: folio_consecutivos folio_consecutivos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.folio_consecutivos
    ADD CONSTRAINT folio_consecutivos_pkey PRIMARY KEY (anio);


--
-- Name: formato_generaciones formato_generaciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formato_generaciones
    ADD CONSTRAINT formato_generaciones_pkey PRIMARY KEY (id);


--
-- Name: formatos formatos_clave_ciclo_version_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formatos
    ADD CONSTRAINT formatos_clave_ciclo_version_unique UNIQUE (clave, ciclo, version);


--
-- Name: formatos formatos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formatos
    ADD CONSTRAINT formatos_pkey PRIMARY KEY (id);


--
-- Name: grupos grupos_periodo_id_materia_id_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_periodo_id_materia_id_clave_unique UNIQUE (periodo_id, materia_id, clave);


--
-- Name: grupos grupos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_pkey PRIMARY KEY (id);


--
-- Name: inscripciones_materia inscripciones_materia_alumno_id_grupo_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inscripciones_materia
    ADD CONSTRAINT inscripciones_materia_alumno_id_grupo_id_unique UNIQUE (alumno_id, grupo_id);


--
-- Name: inscripciones_materia inscripciones_materia_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inscripciones_materia
    ADD CONSTRAINT inscripciones_materia_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: materias materias_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.materias
    ADD CONSTRAINT materias_pkey PRIMARY KEY (id);


--
-- Name: materias materias_plan_estudio_id_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.materias
    ADD CONSTRAINT materias_plan_estudio_id_clave_unique UNIQUE (plan_estudio_id, clave);


--
-- Name: metricas_definiciones metricas_definiciones_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_definiciones
    ADD CONSTRAINT metricas_definiciones_clave_unique UNIQUE (clave);


--
-- Name: metricas_definiciones metricas_definiciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_definiciones
    ADD CONSTRAINT metricas_definiciones_pkey PRIMARY KEY (id);


--
-- Name: metricas_valores metricas_valores_metrica_id_fecha_dimension_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_valores
    ADD CONSTRAINT metricas_valores_metrica_id_fecha_dimension_clave_unique UNIQUE (metrica_id, fecha, dimension_clave);


--
-- Name: metricas_valores metricas_valores_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_valores
    ADD CONSTRAINT metricas_valores_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: modalidades modalidades_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.modalidades
    ADD CONSTRAINT modalidades_clave_unique UNIQUE (clave);


--
-- Name: modalidades modalidades_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.modalidades
    ADD CONSTRAINT modalidades_pkey PRIMARY KEY (id);


--
-- Name: model_has_permissions model_has_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_permissions
    ADD CONSTRAINT model_has_permissions_pkey PRIMARY KEY (permission_id, model_id, model_type);


--
-- Name: model_has_roles model_has_roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_roles
    ADD CONSTRAINT model_has_roles_pkey PRIMARY KEY (role_id, model_id, model_type);


--
-- Name: parametros_academicos parametros_academicos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.parametros_academicos
    ADD CONSTRAINT parametros_academicos_pkey PRIMARY KEY (id);


--
-- Name: passkeys passkeys_credential_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passkeys
    ADD CONSTRAINT passkeys_credential_id_unique UNIQUE (credential_id);


--
-- Name: passkeys passkeys_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passkeys
    ADD CONSTRAINT passkeys_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: periodos periodos_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periodos
    ADD CONSTRAINT periodos_clave_unique UNIQUE (clave);


--
-- Name: periodos periodos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periodos
    ADD CONSTRAINT periodos_pkey PRIMARY KEY (id);


--
-- Name: permissions permissions_name_guard_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_name_guard_name_unique UNIQUE (name, guard_name);


--
-- Name: permissions permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_pkey PRIMARY KEY (id);


--
-- Name: personas personas_curp_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas
    ADD CONSTRAINT personas_curp_unique UNIQUE (curp);


--
-- Name: personas personas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas
    ADD CONSTRAINT personas_pkey PRIMARY KEY (id);


--
-- Name: personas personas_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personas
    ADD CONSTRAINT personas_uuid_unique UNIQUE (uuid);


--
-- Name: planes_estudio planes_estudio_carrera_id_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.planes_estudio
    ADD CONSTRAINT planes_estudio_carrera_id_clave_unique UNIQUE (carrera_id, clave);


--
-- Name: planes_estudio planes_estudio_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.planes_estudio
    ADD CONSTRAINT planes_estudio_pkey PRIMARY KEY (id);


--
-- Name: preregistros preregistros_folio_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_folio_unique UNIQUE (folio);


--
-- Name: preregistros preregistros_persona_id_convocatoria_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_persona_id_convocatoria_id_unique UNIQUE (persona_id, convocatoria_id);


--
-- Name: preregistros preregistros_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_pkey PRIMARY KEY (id);


--
-- Name: preregistros preregistros_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_uuid_unique UNIQUE (uuid);


--
-- Name: recuperaciones recuperaciones_inscripcion_materia_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recuperaciones
    ADD CONSTRAINT recuperaciones_inscripcion_materia_id_unique UNIQUE (inscripcion_materia_id);


--
-- Name: recuperaciones recuperaciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recuperaciones
    ADD CONSTRAINT recuperaciones_pkey PRIMARY KEY (id);


--
-- Name: registros registros_alumno_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_alumno_id_unique UNIQUE (alumno_id);


--
-- Name: registros registros_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_pkey PRIMARY KEY (id);


--
-- Name: registros registros_preregistro_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_preregistro_id_unique UNIQUE (preregistro_id);


--
-- Name: registros registros_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_uuid_unique UNIQUE (uuid);


--
-- Name: reinscripciones reinscripciones_alumno_id_periodo_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reinscripciones
    ADD CONSTRAINT reinscripciones_alumno_id_periodo_id_unique UNIQUE (alumno_id, periodo_id);


--
-- Name: reinscripciones reinscripciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reinscripciones
    ADD CONSTRAINT reinscripciones_pkey PRIMARY KEY (id);


--
-- Name: role_has_permissions role_has_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_has_permissions
    ADD CONSTRAINT role_has_permissions_pkey PRIMARY KEY (permission_id, role_id);


--
-- Name: roles roles_name_guard_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_name_guard_name_unique UNIQUE (name, guard_name);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: sedes_externas sedes_externas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sedes_externas
    ADD CONSTRAINT sedes_externas_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: situacion_academica_historial situacion_academica_historial_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.situacion_academica_historial
    ADD CONSTRAINT situacion_academica_historial_pkey PRIMARY KEY (id);


--
-- Name: tipos_documento tipos_documento_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tipos_documento
    ADD CONSTRAINT tipos_documento_clave_unique UNIQUE (clave);


--
-- Name: tipos_documento tipos_documento_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tipos_documento
    ADD CONSTRAINT tipos_documento_pkey PRIMARY KEY (id);


--
-- Name: tipos_tramite tipos_tramite_clave_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tipos_tramite
    ADD CONSTRAINT tipos_tramite_clave_unique UNIQUE (clave);


--
-- Name: tipos_tramite tipos_tramite_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tipos_tramite
    ADD CONSTRAINT tipos_tramite_pkey PRIMARY KEY (id);


--
-- Name: tramite_historial tramite_historial_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramite_historial
    ADD CONSTRAINT tramite_historial_pkey PRIMARY KEY (id);


--
-- Name: tramites tramites_folio_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_folio_unique UNIQUE (folio);


--
-- Name: tramites tramites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_pkey PRIMARY KEY (id);


--
-- Name: tramites tramites_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_uuid_unique UNIQUE (uuid);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_persona_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_persona_id_unique UNIQUE (persona_id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: verificaciones_documento verificaciones_documento_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.verificaciones_documento
    ADD CONSTRAINT verificaciones_documento_pkey PRIMARY KEY (id);


--
-- Name: actas_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX actas_estado_index ON public.actas USING btree (estado);


--
-- Name: alertas_alumno_id_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX alertas_alumno_id_estado_index ON public.alertas USING btree (alumno_id, estado);


--
-- Name: alertas_estado_tipo_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX alertas_estado_tipo_index ON public.alertas USING btree (estado, tipo);


--
-- Name: alumnos_carrera_id_estatus_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX alumnos_carrera_id_estatus_index ON public.alumnos USING btree (carrera_id, estatus);


--
-- Name: alumnos_situacion_academica_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX alumnos_situacion_academica_index ON public.alumnos USING btree (situacion_academica);


--
-- Name: bitacora_accesos_recurso_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_recurso_idx ON ONLY public.bitacora_accesos USING btree (recurso_tipo, recurso_id);


--
-- Name: bitacora_accesos_2026_10_recurso_tipo_recurso_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_2026_10_recurso_tipo_recurso_id_idx ON public.bitacora_accesos_2026_10 USING btree (recurso_tipo, recurso_id);


--
-- Name: bitacora_accesos_usuario_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_usuario_idx ON ONLY public.bitacora_accesos USING btree (usuario_id, created_at);


--
-- Name: bitacora_accesos_2026_10_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_2026_10_usuario_id_created_at_idx ON public.bitacora_accesos_2026_10 USING btree (usuario_id, created_at);


--
-- Name: bitacora_accesos_2026_11_recurso_tipo_recurso_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_2026_11_recurso_tipo_recurso_id_idx ON public.bitacora_accesos_2026_11 USING btree (recurso_tipo, recurso_id);


--
-- Name: bitacora_accesos_2026_11_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_2026_11_usuario_id_created_at_idx ON public.bitacora_accesos_2026_11 USING btree (usuario_id, created_at);


--
-- Name: bitacora_accesos_default_recurso_tipo_recurso_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_default_recurso_tipo_recurso_id_idx ON public.bitacora_accesos_default USING btree (recurso_tipo, recurso_id);


--
-- Name: bitacora_accesos_default_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_accesos_default_usuario_id_created_at_idx ON public.bitacora_accesos_default USING btree (usuario_id, created_at);


--
-- Name: bitacora_autenticacion_ip_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_ip_idx ON ONLY public.bitacora_autenticacion USING btree (ip, created_at);


--
-- Name: bitacora_autenticacion_2026_10_ip_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_2026_10_ip_created_at_idx ON public.bitacora_autenticacion_2026_10 USING btree (ip, created_at);


--
-- Name: bitacora_autenticacion_usuario_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_usuario_idx ON ONLY public.bitacora_autenticacion USING btree (usuario_id, created_at);


--
-- Name: bitacora_autenticacion_2026_10_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_2026_10_usuario_id_created_at_idx ON public.bitacora_autenticacion_2026_10 USING btree (usuario_id, created_at);


--
-- Name: bitacora_autenticacion_2026_11_ip_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_2026_11_ip_created_at_idx ON public.bitacora_autenticacion_2026_11 USING btree (ip, created_at);


--
-- Name: bitacora_autenticacion_2026_11_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_2026_11_usuario_id_created_at_idx ON public.bitacora_autenticacion_2026_11 USING btree (usuario_id, created_at);


--
-- Name: bitacora_autenticacion_default_ip_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_default_ip_created_at_idx ON public.bitacora_autenticacion_default USING btree (ip, created_at);


--
-- Name: bitacora_autenticacion_default_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_autenticacion_default_usuario_id_created_at_idx ON public.bitacora_autenticacion_default USING btree (usuario_id, created_at);


--
-- Name: bitacora_cambios_entidad_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_entidad_idx ON ONLY public.bitacora_cambios USING btree (entidad, entidad_id);


--
-- Name: bitacora_cambios_2026_10_entidad_entidad_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_2026_10_entidad_entidad_id_idx ON public.bitacora_cambios_2026_10 USING btree (entidad, entidad_id);


--
-- Name: bitacora_cambios_usuario_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_usuario_idx ON ONLY public.bitacora_cambios USING btree (usuario_id, created_at);


--
-- Name: bitacora_cambios_2026_10_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_2026_10_usuario_id_created_at_idx ON public.bitacora_cambios_2026_10 USING btree (usuario_id, created_at);


--
-- Name: bitacora_cambios_2026_11_entidad_entidad_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_2026_11_entidad_entidad_id_idx ON public.bitacora_cambios_2026_11 USING btree (entidad, entidad_id);


--
-- Name: bitacora_cambios_2026_11_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_2026_11_usuario_id_created_at_idx ON public.bitacora_cambios_2026_11 USING btree (usuario_id, created_at);


--
-- Name: bitacora_cambios_default_entidad_entidad_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_default_entidad_entidad_id_idx ON public.bitacora_cambios_default USING btree (entidad, entidad_id);


--
-- Name: bitacora_cambios_default_usuario_id_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX bitacora_cambios_default_usuario_id_created_at_idx ON public.bitacora_cambios_default USING btree (usuario_id, created_at);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: casos_academicos_abierto_unico; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX casos_academicos_abierto_unico ON public.casos_academicos USING btree (alumno_id, periodo_id, tipo) WHERE ((estado)::text <> 'resuelto'::text);


--
-- Name: casos_academicos_estado_tipo_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX casos_academicos_estado_tipo_index ON public.casos_academicos USING btree (estado, tipo);


--
-- Name: certificados_bachillerato_estado_verificacion_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX certificados_bachillerato_estado_verificacion_index ON public.certificados_bachillerato USING btree (estado_verificacion);


--
-- Name: certificados_bachillerato_folio_certificado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX certificados_bachillerato_folio_certificado_index ON public.certificados_bachillerato USING btree (folio_certificado);


--
-- Name: documentos_emitidos_sha256_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documentos_emitidos_sha256_index ON public.documentos_emitidos USING btree (sha256);


--
-- Name: documentos_origen_tipo_origen_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documentos_origen_tipo_origen_id_index ON public.documentos USING btree (origen_tipo, origen_id);


--
-- Name: documentos_persona_id_tipo_documento_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documentos_persona_id_tipo_documento_id_index ON public.documentos USING btree (persona_id, tipo_documento_id);


--
-- Name: documentos_sha256_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documentos_sha256_index ON public.documentos USING btree (sha256);


--
-- Name: formatos_vigente_unico; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX formatos_vigente_unico ON public.formatos USING btree (clave, ciclo) WHERE vigente;


--
-- Name: grupos_docente_id_periodo_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX grupos_docente_id_periodo_id_index ON public.grupos USING btree (docente_id, periodo_id);


--
-- Name: inscripciones_materia_alumno_id_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inscripciones_materia_alumno_id_estado_index ON public.inscripciones_materia USING btree (alumno_id, estado);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: materias_plan_estudio_id_cuatrimestre_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX materias_plan_estudio_id_cuatrimestre_index ON public.materias USING btree (plan_estudio_id, cuatrimestre);


--
-- Name: metricas_valores_metrica_id_periodo_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX metricas_valores_metrica_id_periodo_id_index ON public.metricas_valores USING btree (metrica_id, periodo_id);


--
-- Name: model_has_permissions_model_id_model_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX model_has_permissions_model_id_model_type_index ON public.model_has_permissions USING btree (model_id, model_type);


--
-- Name: model_has_roles_model_id_model_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX model_has_roles_model_id_model_type_index ON public.model_has_roles USING btree (model_id, model_type);


--
-- Name: parametros_academicos_unico; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX parametros_academicos_unico ON public.parametros_academicos USING btree (clave, plan_estudio_id, vigente_desde_periodo_id) NULLS NOT DISTINCT;


--
-- Name: passkeys_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX passkeys_user_id_index ON public.passkeys USING btree (user_id);


--
-- Name: personas_primer_apellido_segundo_apellido_nombres_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personas_primer_apellido_segundo_apellido_nombres_index ON public.personas USING btree (primer_apellido, segundo_apellido, nombres);


--
-- Name: preregistros_convocatoria_id_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX preregistros_convocatoria_id_estado_index ON public.preregistros USING btree (convocatoria_id, estado);


--
-- Name: recuperaciones_estado_fecha_limite_inicio_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX recuperaciones_estado_fecha_limite_inicio_index ON public.recuperaciones USING btree (estado, fecha_limite_inicio);


--
-- Name: registros_periodo_id_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX registros_periodo_id_estado_index ON public.registros USING btree (periodo_id, estado);


--
-- Name: reinscripciones_periodo_id_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reinscripciones_periodo_id_estado_index ON public.reinscripciones USING btree (periodo_id, estado);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: situacion_academica_historial_alumno_id_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX situacion_academica_historial_alumno_id_created_at_index ON public.situacion_academica_historial USING btree (alumno_id, created_at);


--
-- Name: tramite_historial_tramite_id_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tramite_historial_tramite_id_created_at_index ON public.tramite_historial USING btree (tramite_id, created_at);


--
-- Name: tramites_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tramites_created_at_index ON public.tramites USING btree (created_at);


--
-- Name: tramites_estado_tipo_tramite_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tramites_estado_tipo_tramite_id_index ON public.tramites USING btree (estado, tipo_tramite_id);


--
-- Name: verificaciones_documento_documento_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX verificaciones_documento_documento_id_index ON public.verificaciones_documento USING btree (documento_id);


--
-- Name: bitacora_accesos_2026_10_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_pkey ATTACH PARTITION public.bitacora_accesos_2026_10_pkey;


--
-- Name: bitacora_accesos_2026_10_recurso_tipo_recurso_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_recurso_idx ATTACH PARTITION public.bitacora_accesos_2026_10_recurso_tipo_recurso_id_idx;


--
-- Name: bitacora_accesos_2026_10_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_usuario_idx ATTACH PARTITION public.bitacora_accesos_2026_10_usuario_id_created_at_idx;


--
-- Name: bitacora_accesos_2026_11_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_pkey ATTACH PARTITION public.bitacora_accesos_2026_11_pkey;


--
-- Name: bitacora_accesos_2026_11_recurso_tipo_recurso_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_recurso_idx ATTACH PARTITION public.bitacora_accesos_2026_11_recurso_tipo_recurso_id_idx;


--
-- Name: bitacora_accesos_2026_11_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_usuario_idx ATTACH PARTITION public.bitacora_accesos_2026_11_usuario_id_created_at_idx;


--
-- Name: bitacora_accesos_default_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_pkey ATTACH PARTITION public.bitacora_accesos_default_pkey;


--
-- Name: bitacora_accesos_default_recurso_tipo_recurso_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_recurso_idx ATTACH PARTITION public.bitacora_accesos_default_recurso_tipo_recurso_id_idx;


--
-- Name: bitacora_accesos_default_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_accesos_usuario_idx ATTACH PARTITION public.bitacora_accesos_default_usuario_id_created_at_idx;


--
-- Name: bitacora_autenticacion_2026_10_ip_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_ip_idx ATTACH PARTITION public.bitacora_autenticacion_2026_10_ip_created_at_idx;


--
-- Name: bitacora_autenticacion_2026_10_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_pkey ATTACH PARTITION public.bitacora_autenticacion_2026_10_pkey;


--
-- Name: bitacora_autenticacion_2026_10_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_usuario_idx ATTACH PARTITION public.bitacora_autenticacion_2026_10_usuario_id_created_at_idx;


--
-- Name: bitacora_autenticacion_2026_11_ip_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_ip_idx ATTACH PARTITION public.bitacora_autenticacion_2026_11_ip_created_at_idx;


--
-- Name: bitacora_autenticacion_2026_11_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_pkey ATTACH PARTITION public.bitacora_autenticacion_2026_11_pkey;


--
-- Name: bitacora_autenticacion_2026_11_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_usuario_idx ATTACH PARTITION public.bitacora_autenticacion_2026_11_usuario_id_created_at_idx;


--
-- Name: bitacora_autenticacion_default_ip_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_ip_idx ATTACH PARTITION public.bitacora_autenticacion_default_ip_created_at_idx;


--
-- Name: bitacora_autenticacion_default_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_pkey ATTACH PARTITION public.bitacora_autenticacion_default_pkey;


--
-- Name: bitacora_autenticacion_default_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_autenticacion_usuario_idx ATTACH PARTITION public.bitacora_autenticacion_default_usuario_id_created_at_idx;


--
-- Name: bitacora_cambios_2026_10_entidad_entidad_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_entidad_idx ATTACH PARTITION public.bitacora_cambios_2026_10_entidad_entidad_id_idx;


--
-- Name: bitacora_cambios_2026_10_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_pkey ATTACH PARTITION public.bitacora_cambios_2026_10_pkey;


--
-- Name: bitacora_cambios_2026_10_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_usuario_idx ATTACH PARTITION public.bitacora_cambios_2026_10_usuario_id_created_at_idx;


--
-- Name: bitacora_cambios_2026_11_entidad_entidad_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_entidad_idx ATTACH PARTITION public.bitacora_cambios_2026_11_entidad_entidad_id_idx;


--
-- Name: bitacora_cambios_2026_11_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_pkey ATTACH PARTITION public.bitacora_cambios_2026_11_pkey;


--
-- Name: bitacora_cambios_2026_11_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_usuario_idx ATTACH PARTITION public.bitacora_cambios_2026_11_usuario_id_created_at_idx;


--
-- Name: bitacora_cambios_default_entidad_entidad_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_entidad_idx ATTACH PARTITION public.bitacora_cambios_default_entidad_entidad_id_idx;


--
-- Name: bitacora_cambios_default_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_pkey ATTACH PARTITION public.bitacora_cambios_default_pkey;


--
-- Name: bitacora_cambios_default_usuario_id_created_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.bitacora_cambios_usuario_idx ATTACH PARTITION public.bitacora_cambios_default_usuario_id_created_at_idx;


--
-- Name: actas actas_cerrada_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.actas
    ADD CONSTRAINT actas_cerrada_por_foreign FOREIGN KEY (cerrada_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: actas actas_grupo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.actas
    ADD CONSTRAINT actas_grupo_id_foreign FOREIGN KEY (grupo_id) REFERENCES public.grupos(id) ON DELETE RESTRICT;


--
-- Name: alertas alertas_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: alertas alertas_atendida_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_atendida_por_foreign FOREIGN KEY (atendida_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: alertas alertas_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: alertas alertas_persona_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_persona_id_foreign FOREIGN KEY (persona_id) REFERENCES public.personas(id) ON DELETE RESTRICT;


--
-- Name: alumnos alumnos_carrera_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_carrera_id_foreign FOREIGN KEY (carrera_id) REFERENCES public.carreras(id) ON DELETE RESTRICT;


--
-- Name: alumnos alumnos_modalidad_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_modalidad_id_foreign FOREIGN KEY (modalidad_id) REFERENCES public.modalidades(id) ON DELETE RESTRICT;


--
-- Name: alumnos alumnos_periodo_ingreso_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_periodo_ingreso_id_foreign FOREIGN KEY (periodo_ingreso_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: alumnos alumnos_persona_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_persona_id_foreign FOREIGN KEY (persona_id) REFERENCES public.personas(id) ON DELETE RESTRICT;


--
-- Name: alumnos alumnos_plan_estudio_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_plan_estudio_id_foreign FOREIGN KEY (plan_estudio_id) REFERENCES public.planes_estudio(id) ON DELETE RESTRICT;


--
-- Name: alumnos alumnos_sede_externa_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alumnos
    ADD CONSTRAINT alumnos_sede_externa_id_foreign FOREIGN KEY (sede_externa_id) REFERENCES public.sedes_externas(id) ON DELETE RESTRICT;


--
-- Name: calificaciones calificaciones_acta_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.calificaciones
    ADD CONSTRAINT calificaciones_acta_id_foreign FOREIGN KEY (acta_id) REFERENCES public.actas(id) ON DELETE RESTRICT;


--
-- Name: calificaciones calificaciones_capturada_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.calificaciones
    ADD CONSTRAINT calificaciones_capturada_por_foreign FOREIGN KEY (capturada_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: calificaciones calificaciones_inscripcion_materia_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.calificaciones
    ADD CONSTRAINT calificaciones_inscripcion_materia_id_foreign FOREIGN KEY (inscripcion_materia_id) REFERENCES public.inscripciones_materia(id) ON DELETE RESTRICT;


--
-- Name: cambios_carrera cambios_carrera_carrera_destino_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_carrera_destino_id_foreign FOREIGN KEY (carrera_destino_id) REFERENCES public.carreras(id) ON DELETE RESTRICT;


--
-- Name: cambios_carrera cambios_carrera_carrera_origen_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_carrera_origen_id_foreign FOREIGN KEY (carrera_origen_id) REFERENCES public.carreras(id) ON DELETE RESTRICT;


--
-- Name: cambios_carrera cambios_carrera_modalidad_destino_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_modalidad_destino_id_foreign FOREIGN KEY (modalidad_destino_id) REFERENCES public.modalidades(id) ON DELETE RESTRICT;


--
-- Name: cambios_carrera cambios_carrera_preregistro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_preregistro_id_foreign FOREIGN KEY (preregistro_id) REFERENCES public.preregistros(id) ON DELETE RESTRICT;


--
-- Name: cambios_carrera cambios_carrera_resuelto_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_resuelto_por_foreign FOREIGN KEY (resuelto_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: cambios_carrera cambios_carrera_tramite_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cambios_carrera
    ADD CONSTRAINT cambios_carrera_tramite_id_foreign FOREIGN KEY (tramite_id) REFERENCES public.tramites(id) ON DELETE RESTRICT;


--
-- Name: carrera_modalidad carrera_modalidad_carrera_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.carrera_modalidad
    ADD CONSTRAINT carrera_modalidad_carrera_id_foreign FOREIGN KEY (carrera_id) REFERENCES public.carreras(id) ON DELETE CASCADE;


--
-- Name: carrera_modalidad carrera_modalidad_modalidad_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.carrera_modalidad
    ADD CONSTRAINT carrera_modalidad_modalidad_id_foreign FOREIGN KEY (modalidad_id) REFERENCES public.modalidades(id) ON DELETE RESTRICT;


--
-- Name: casos_academicos casos_academicos_abierto_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.casos_academicos
    ADD CONSTRAINT casos_academicos_abierto_por_foreign FOREIGN KEY (abierto_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: casos_academicos casos_academicos_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.casos_academicos
    ADD CONSTRAINT casos_academicos_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: casos_academicos casos_academicos_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.casos_academicos
    ADD CONSTRAINT casos_academicos_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: casos_academicos casos_academicos_resuelto_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.casos_academicos
    ADD CONSTRAINT casos_academicos_resuelto_por_foreign FOREIGN KEY (resuelto_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: certificados_bachillerato certificados_bachillerato_documento_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.certificados_bachillerato
    ADD CONSTRAINT certificados_bachillerato_documento_id_foreign FOREIGN KEY (documento_id) REFERENCES public.documentos(id) ON DELETE RESTRICT;


--
-- Name: certificados_bachillerato certificados_bachillerato_persona_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.certificados_bachillerato
    ADD CONSTRAINT certificados_bachillerato_persona_id_foreign FOREIGN KEY (persona_id) REFERENCES public.personas(id) ON DELETE RESTRICT;


--
-- Name: certificados_bachillerato certificados_bachillerato_verificado_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.certificados_bachillerato
    ADD CONSTRAINT certificados_bachillerato_verificado_por_foreign FOREIGN KEY (verificado_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: convocatoria_documentos convocatoria_documentos_convocatoria_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convocatoria_documentos
    ADD CONSTRAINT convocatoria_documentos_convocatoria_id_foreign FOREIGN KEY (convocatoria_id) REFERENCES public.convocatorias(id) ON DELETE CASCADE;


--
-- Name: convocatoria_documentos convocatoria_documentos_tipo_documento_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convocatoria_documentos
    ADD CONSTRAINT convocatoria_documentos_tipo_documento_id_foreign FOREIGN KEY (tipo_documento_id) REFERENCES public.tipos_documento(id) ON DELETE RESTRICT;


--
-- Name: convocatorias convocatorias_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convocatorias
    ADD CONSTRAINT convocatorias_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: correcciones_calificacion correcciones_calificacion_autorizada_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.correcciones_calificacion
    ADD CONSTRAINT correcciones_calificacion_autorizada_por_foreign FOREIGN KEY (autorizada_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: correcciones_calificacion correcciones_calificacion_calificacion_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.correcciones_calificacion
    ADD CONSTRAINT correcciones_calificacion_calificacion_id_foreign FOREIGN KEY (calificacion_id) REFERENCES public.calificaciones(id) ON DELETE RESTRICT;


--
-- Name: correcciones_calificacion correcciones_calificacion_solicitada_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.correcciones_calificacion
    ADD CONSTRAINT correcciones_calificacion_solicitada_por_foreign FOREIGN KEY (solicitada_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: documentos_emitidos documentos_emitidos_emitido_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos_emitidos
    ADD CONSTRAINT documentos_emitidos_emitido_por_foreign FOREIGN KEY (emitido_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: documentos_emitidos documentos_emitidos_tramite_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos_emitidos
    ADD CONSTRAINT documentos_emitidos_tramite_id_foreign FOREIGN KEY (tramite_id) REFERENCES public.tramites(id) ON DELETE RESTRICT;


--
-- Name: documentos documentos_persona_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos
    ADD CONSTRAINT documentos_persona_id_foreign FOREIGN KEY (persona_id) REFERENCES public.personas(id) ON DELETE RESTRICT;


--
-- Name: documentos documentos_subido_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos
    ADD CONSTRAINT documentos_subido_por_foreign FOREIGN KEY (subido_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: documentos documentos_tipo_documento_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documentos
    ADD CONSTRAINT documentos_tipo_documento_id_foreign FOREIGN KEY (tipo_documento_id) REFERENCES public.tipos_documento(id) ON DELETE RESTRICT;


--
-- Name: formato_generaciones formato_generaciones_formato_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formato_generaciones
    ADD CONSTRAINT formato_generaciones_formato_id_foreign FOREIGN KEY (formato_id) REFERENCES public.formatos(id) ON DELETE RESTRICT;


--
-- Name: formato_generaciones formato_generaciones_generado_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formato_generaciones
    ADD CONSTRAINT formato_generaciones_generado_por_foreign FOREIGN KEY (generado_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: formato_generaciones formato_generaciones_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.formato_generaciones
    ADD CONSTRAINT formato_generaciones_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: grupos grupos_docente_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_docente_id_foreign FOREIGN KEY (docente_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: grupos grupos_materia_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_materia_id_foreign FOREIGN KEY (materia_id) REFERENCES public.materias(id) ON DELETE RESTRICT;


--
-- Name: grupos grupos_modalidad_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_modalidad_id_foreign FOREIGN KEY (modalidad_id) REFERENCES public.modalidades(id) ON DELETE RESTRICT;


--
-- Name: grupos grupos_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: grupos grupos_sede_externa_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_sede_externa_id_foreign FOREIGN KEY (sede_externa_id) REFERENCES public.sedes_externas(id) ON DELETE RESTRICT;


--
-- Name: inscripciones_materia inscripciones_materia_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inscripciones_materia
    ADD CONSTRAINT inscripciones_materia_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: inscripciones_materia inscripciones_materia_grupo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inscripciones_materia
    ADD CONSTRAINT inscripciones_materia_grupo_id_foreign FOREIGN KEY (grupo_id) REFERENCES public.grupos(id) ON DELETE RESTRICT;


--
-- Name: materias materias_plan_estudio_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.materias
    ADD CONSTRAINT materias_plan_estudio_id_foreign FOREIGN KEY (plan_estudio_id) REFERENCES public.planes_estudio(id) ON DELETE RESTRICT;


--
-- Name: metricas_valores metricas_valores_metrica_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_valores
    ADD CONSTRAINT metricas_valores_metrica_id_foreign FOREIGN KEY (metrica_id) REFERENCES public.metricas_definiciones(id) ON DELETE CASCADE;


--
-- Name: metricas_valores metricas_valores_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.metricas_valores
    ADD CONSTRAINT metricas_valores_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: model_has_permissions model_has_permissions_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_permissions
    ADD CONSTRAINT model_has_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON DELETE CASCADE;


--
-- Name: model_has_roles model_has_roles_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_roles
    ADD CONSTRAINT model_has_roles_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE CASCADE;


--
-- Name: parametros_academicos parametros_academicos_plan_estudio_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.parametros_academicos
    ADD CONSTRAINT parametros_academicos_plan_estudio_id_foreign FOREIGN KEY (plan_estudio_id) REFERENCES public.planes_estudio(id) ON DELETE RESTRICT;


--
-- Name: parametros_academicos parametros_academicos_vigente_desde_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.parametros_academicos
    ADD CONSTRAINT parametros_academicos_vigente_desde_periodo_id_foreign FOREIGN KEY (vigente_desde_periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: parametros_academicos parametros_academicos_vigente_hasta_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.parametros_academicos
    ADD CONSTRAINT parametros_academicos_vigente_hasta_periodo_id_foreign FOREIGN KEY (vigente_hasta_periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: passkeys passkeys_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passkeys
    ADD CONSTRAINT passkeys_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: planes_estudio planes_estudio_carrera_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.planes_estudio
    ADD CONSTRAINT planes_estudio_carrera_id_foreign FOREIGN KEY (carrera_id) REFERENCES public.carreras(id) ON DELETE RESTRICT;


--
-- Name: preregistros preregistros_carrera_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_carrera_id_foreign FOREIGN KEY (carrera_id) REFERENCES public.carreras(id) ON DELETE RESTRICT;


--
-- Name: preregistros preregistros_convocatoria_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_convocatoria_id_foreign FOREIGN KEY (convocatoria_id) REFERENCES public.convocatorias(id) ON DELETE RESTRICT;


--
-- Name: preregistros preregistros_modalidad_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_modalidad_id_foreign FOREIGN KEY (modalidad_id) REFERENCES public.modalidades(id) ON DELETE RESTRICT;


--
-- Name: preregistros preregistros_persona_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_persona_id_foreign FOREIGN KEY (persona_id) REFERENCES public.personas(id) ON DELETE RESTRICT;


--
-- Name: preregistros preregistros_resuelto_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.preregistros
    ADD CONSTRAINT preregistros_resuelto_por_foreign FOREIGN KEY (resuelto_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: recuperaciones recuperaciones_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recuperaciones
    ADD CONSTRAINT recuperaciones_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: recuperaciones recuperaciones_inscripcion_materia_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recuperaciones
    ADD CONSTRAINT recuperaciones_inscripcion_materia_id_foreign FOREIGN KEY (inscripcion_materia_id) REFERENCES public.inscripciones_materia(id) ON DELETE RESTRICT;


--
-- Name: recuperaciones recuperaciones_reinscripcion_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recuperaciones
    ADD CONSTRAINT recuperaciones_reinscripcion_id_foreign FOREIGN KEY (reinscripcion_id) REFERENCES public.reinscripciones(id) ON DELETE RESTRICT;


--
-- Name: registros registros_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: registros registros_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: registros registros_preregistro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registros
    ADD CONSTRAINT registros_preregistro_id_foreign FOREIGN KEY (preregistro_id) REFERENCES public.preregistros(id) ON DELETE RESTRICT;


--
-- Name: reinscripciones reinscripciones_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reinscripciones
    ADD CONSTRAINT reinscripciones_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: reinscripciones reinscripciones_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reinscripciones
    ADD CONSTRAINT reinscripciones_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: reinscripciones reinscripciones_tramite_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reinscripciones
    ADD CONSTRAINT reinscripciones_tramite_id_foreign FOREIGN KEY (tramite_id) REFERENCES public.tramites(id) ON DELETE RESTRICT;


--
-- Name: role_has_permissions role_has_permissions_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_has_permissions
    ADD CONSTRAINT role_has_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON DELETE CASCADE;


--
-- Name: role_has_permissions role_has_permissions_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_has_permissions
    ADD CONSTRAINT role_has_permissions_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE CASCADE;


--
-- Name: situacion_academica_historial situacion_academica_historial_alumno_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.situacion_academica_historial
    ADD CONSTRAINT situacion_academica_historial_alumno_id_foreign FOREIGN KEY (alumno_id) REFERENCES public.alumnos(id) ON DELETE RESTRICT;


--
-- Name: situacion_academica_historial situacion_academica_historial_periodo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.situacion_academica_historial
    ADD CONSTRAINT situacion_academica_historial_periodo_id_foreign FOREIGN KEY (periodo_id) REFERENCES public.periodos(id) ON DELETE RESTRICT;


--
-- Name: situacion_academica_historial situacion_academica_historial_usuario_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.situacion_academica_historial
    ADD CONSTRAINT situacion_academica_historial_usuario_id_foreign FOREIGN KEY (usuario_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: tramite_historial tramite_historial_tramite_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramite_historial
    ADD CONSTRAINT tramite_historial_tramite_id_foreign FOREIGN KEY (tramite_id) REFERENCES public.tramites(id) ON DELETE RESTRICT;


--
-- Name: tramite_historial tramite_historial_usuario_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramite_historial
    ADD CONSTRAINT tramite_historial_usuario_id_foreign FOREIGN KEY (usuario_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: tramites tramites_solicitante_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_solicitante_id_foreign FOREIGN KEY (solicitante_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: tramites tramites_tipo_tramite_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_tipo_tramite_id_foreign FOREIGN KEY (tipo_tramite_id) REFERENCES public.tipos_tramite(id) ON DELETE RESTRICT;


--
-- Name: users users_persona_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_persona_id_foreign FOREIGN KEY (persona_id) REFERENCES public.personas(id) ON DELETE RESTRICT;


--
-- Name: verificaciones_documento verificaciones_documento_documento_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.verificaciones_documento
    ADD CONSTRAINT verificaciones_documento_documento_id_foreign FOREIGN KEY (documento_id) REFERENCES public.documentos(id) ON DELETE RESTRICT;


--
-- Name: verificaciones_documento verificaciones_documento_verificado_por_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.verificaciones_documento
    ADD CONSTRAINT verificaciones_documento_verificado_por_foreign FOREIGN KEY (verificado_por) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict c8OHGfCxaIkDfYl7cx9s8Haq5nrL8AiIoHhSDdBGGkczFpVGUcJIbeklCTrdhUP

