-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-10-19 20:59:32
-- Base de datos: secure_system
-- ============================================

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;

-- --------------------------------------------------------
-- Tabla: actas_entrega
-- --------------------------------------------------------

CREATE TABLE actas_entrega (id integer NOT NULL, ticket_id integer NOT NULL, generated_by integer NOT NULL, signed smallint NOT NULL, signed_at timestamp without time zone, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY actas_entrega ADD CONSTRAINT actas_entrega_pkey PRIMARY KEY (id);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.actas_entrega_id_seq;
ALTER SEQUENCE public.actas_entrega_id_seq OWNED BY actas_entrega.id;
ALTER TABLE actas_entrega ALTER COLUMN id SET DEFAULT nextval('public.actas_entrega_id_seq');
SELECT setval('public.actas_entrega_id_seq', 1, true);



-- --------------------------------------------------------
-- Tabla: audit_log
-- --------------------------------------------------------

CREATE TABLE audit_log (id integer NOT NULL, user_id integer, action character varying(100) NOT NULL, details text, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY audit_log ADD CONSTRAINT audit_log_pkey PRIMARY KEY (id);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.audit_log_id_seq;
ALTER SEQUENCE public.audit_log_id_seq OWNED BY audit_log.id;
ALTER TABLE audit_log ALTER COLUMN id SET DEFAULT nextval('public.audit_log_id_seq');
SELECT setval('public.audit_log_id_seq', 12, true);



-- --------------------------------------------------------
-- Tabla: diagnosticos
-- --------------------------------------------------------

CREATE TABLE diagnosticos (id integer NOT NULL, ticket_id integer NOT NULL, technician_id integer NOT NULL, diagnosis text NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY diagnosticos ADD CONSTRAINT diagnosticos_pkey PRIMARY KEY (id);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.diagnosticos_id_seq;
ALTER SEQUENCE public.diagnosticos_id_seq OWNED BY diagnosticos.id;
ALTER TABLE diagnosticos ALTER COLUMN id SET DEFAULT nextval('public.diagnosticos_id_seq');
SELECT setval('public.diagnosticos_id_seq', 1, true);



-- --------------------------------------------------------
-- Tabla: ip_blacklist
-- --------------------------------------------------------

CREATE TABLE ip_blacklist (ip character varying(45) NOT NULL, reason text, expires timestamp without time zone NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY ip_blacklist ADD CONSTRAINT ip_blacklist_pkey PRIMARY KEY (ip);



-- --------------------------------------------------------
-- Tabla: pruebas_funcionamiento
-- --------------------------------------------------------

CREATE TABLE pruebas_funcionamiento (id integer NOT NULL, ticket_id integer NOT NULL, technician_id integer NOT NULL, result text NOT NULL, passed smallint NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY pruebas_funcionamiento ADD CONSTRAINT pruebas_funcionamiento_pkey PRIMARY KEY (id);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.pruebas_funcionamiento_id_seq;
ALTER SEQUENCE public.pruebas_funcionamiento_id_seq OWNED BY pruebas_funcionamiento.id;
ALTER TABLE pruebas_funcionamiento ALTER COLUMN id SET DEFAULT nextval('public.pruebas_funcionamiento_id_seq');
SELECT setval('public.pruebas_funcionamiento_id_seq', 1, true);



-- --------------------------------------------------------
-- Tabla: rate_limit
-- --------------------------------------------------------

CREATE TABLE rate_limit (id integer NOT NULL, ip character varying(45) NOT NULL, action character varying(50) NOT NULL, request_time timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY rate_limit ADD CONSTRAINT rate_limit_pkey PRIMARY KEY (id);
CREATE INDEX IF NOT EXISTS idx_rate_limit_ip_action_time ON rate_limit USING btree (ip, action, request_time);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.rate_limit_id_seq;
ALTER SEQUENCE public.rate_limit_id_seq OWNED BY rate_limit.id;
ALTER TABLE rate_limit ALTER COLUMN id SET DEFAULT nextval('public.rate_limit_id_seq');
SELECT setval('public.rate_limit_id_seq', 222, true);



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id integer NOT NULL, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY security_logs ADD CONSTRAINT security_logs_pkey PRIMARY KEY (id);
CREATE INDEX IF NOT EXISTS idx_security_logs_ip_time ON security_logs USING btree (ip, created_at);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.security_logs_id_seq;
ALTER SEQUENCE public.security_logs_id_seq OWNED BY security_logs.id;
ALTER TABLE security_logs ALTER COLUMN id SET DEFAULT nextval('public.security_logs_id_seq');
SELECT setval('public.security_logs_id_seq', 221, true);



-- --------------------------------------------------------
-- Tabla: security_questions
-- --------------------------------------------------------

CREATE TABLE security_questions (id integer NOT NULL, user_id integer NOT NULL, question_1 text NOT NULL, answer_1 text NOT NULL, question_2 text NOT NULL, answer_2 text NOT NULL, question_3 text NOT NULL, answer_3 text NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now(), updated_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY security_questions ADD CONSTRAINT security_questions_pkey PRIMARY KEY (id);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.security_questions_id_seq;
ALTER SEQUENCE public.security_questions_id_seq OWNED BY security_questions.id;
ALTER TABLE security_questions ALTER COLUMN id SET DEFAULT nextval('public.security_questions_id_seq');
SELECT setval('public.security_questions_id_seq', 2, true);



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id integer NOT NULL, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now(), updated_at timestamp without time zone NOT NULL DEFAULT now(), numero_ticket character varying(20), solucion text, fecha_cierre timestamp without time zone, tiempo_respuesta integer, tiempo_solucion integer, estado_actual character varying(30) DEFAULT 'Abierto'::character varying);

ALTER TABLE ONLY tickets ADD CONSTRAINT tickets_pkey PRIMARY KEY (id);
ALTER TABLE ONLY tickets ADD CONSTRAINT tickets_numero_ticket_key UNIQUE (numero_ticket);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.tickets_id_seq;
ALTER SEQUENCE public.tickets_id_seq OWNED BY tickets.id;
ALTER TABLE tickets ALTER COLUMN id SET DEFAULT nextval('public.tickets_id_seq');
SELECT setval('public.tickets_id_seq', 3, true);



-- --------------------------------------------------------
-- Tabla: users
-- --------------------------------------------------------

CREATE TABLE users (id integer NOT NULL, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now(), updated_at timestamp without time zone NOT NULL DEFAULT now(), session_token character varying(128), full_name character varying(120) NOT NULL, role character varying(20) NOT NULL, email character varying(100), cedula character varying(20));

ALTER TABLE ONLY users ADD CONSTRAINT users_pkey PRIMARY KEY (id);
ALTER TABLE ONLY users ADD CONSTRAINT users_cedula_key UNIQUE (cedula);
ALTER TABLE ONLY users ADD CONSTRAINT users_email_key UNIQUE (email);

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.users_id_seq;
ALTER SEQUENCE public.users_id_seq OWNED BY users.id;
ALTER TABLE users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq');
SELECT setval('public.users_id_seq', 5, true);



