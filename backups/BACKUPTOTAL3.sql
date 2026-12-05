-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-29 00:46:11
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

CREATE TABLE actas_entrega (id SERIAL PRIMARY KEY, ticket_id integer NOT NULL, generated_by integer NOT NULL, signed smallint NOT NULL, signed_at timestamp without time zone, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: actas_entrega

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: audit_log
-- --------------------------------------------------------

CREATE TABLE audit_log (id SERIAL PRIMARY KEY, user_id integer, action character varying(100) NOT NULL, details text, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: audit_log

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: diagnosticos
-- --------------------------------------------------------

CREATE TABLE diagnosticos (id SERIAL PRIMARY KEY, ticket_id integer NOT NULL, technician_id integer NOT NULL, diagnosis text NOT NULL, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: diagnosticos

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: ip_blacklist
-- --------------------------------------------------------

CREATE TABLE ip_blacklist (ip character varying(45) NOT NULL, reason text, expires timestamp without time zone NOT NULL, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: ip_blacklist

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: pruebas_funcionamiento
-- --------------------------------------------------------

CREATE TABLE pruebas_funcionamiento (id SERIAL PRIMARY KEY, ticket_id integer NOT NULL, technician_id integer NOT NULL, result text NOT NULL, passed smallint NOT NULL, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: pruebas_funcionamiento

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: rate_limit
-- --------------------------------------------------------

CREATE TABLE rate_limit (id SERIAL PRIMARY KEY, ip character varying(45) NOT NULL, action character varying(50) NOT NULL, request_time timestamp without time zone NOT NULL);


-- Datos de la tabla: rate_limit

INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (642, '::1', 'login', '2026-07-28 21:24:12.391738');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (643, '::1', 'login', '2026-07-28 21:25:06.71162');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (544, '::1', 'login', '2026-07-26 19:30:01.805796');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (545, '::1', 'login', '2026-07-26 19:30:53.946429');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (546, '::1', 'login', '2026-07-26 19:31:09.735595');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (644, '::1', 'login', '2026-07-28 22:09:55.26392');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (645, '::1', 'login', '2026-07-28 22:09:59.405492');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (646, '::1', 'login', '2026-07-28 22:19:24.813861');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (647, '::1', 'login', '2026-07-28 23:59:03.741481');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (648, '::1', 'login', '2026-07-28 23:59:17.330845');



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id SERIAL PRIMARY KEY, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_logs

INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (215, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 21:25:06.804754');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (184, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 19:31:09.829741');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (216, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 22:09:59.50125');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (217, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 23:59:17.427831');



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id SERIAL PRIMARY KEY, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: tickets

INSERT INTO tickets ("id", "user_id", "technician_id", "subject", "description", "priority", "status", "created_at", "updated_at") VALUES (2, 1, NULL, 'No enciende', 'No enciende', 'media', 'abierto', '2026-07-26 18:47:12.234595', '2026-07-26 18:47:12.234595');



-- --------------------------------------------------------
-- Tabla: users
-- --------------------------------------------------------

CREATE TABLE users (id SERIAL PRIMARY KEY, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL, session_token character varying(128), full_name character varying(120) NOT NULL, role character varying(20) NOT NULL);


-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (1, 'admin', '$2y$10$HM8wP7O8fiS4YgLFHvz2jO9.UHdw1f3F/FjmhrVZSicBQxBHm.zyO', NULL, 0, 1, '2026-07-26 18:37:52.027548', '2026-07-26 18:37:52.027548', '0f0a735fdea9feb0edfb217f690e7c860f7a5045364c7af12698713e34717fc3', 'admin', 'empleado');



