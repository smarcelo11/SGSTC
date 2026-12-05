-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-26 19:28:52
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

CREATE TABLE actas_entrega (id integer NOT NULL, ticket_id integer NOT NULL, generated_by integer NOT NULL, signed smallint NOT NULL, signed_at timestamp without time zone, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: actas_entrega

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: audit_log
-- --------------------------------------------------------

CREATE TABLE audit_log (id integer NOT NULL, user_id integer, action character varying(100) NOT NULL, details text, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: audit_log

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: diagnosticos
-- --------------------------------------------------------

CREATE TABLE diagnosticos (id integer NOT NULL, ticket_id integer NOT NULL, technician_id integer NOT NULL, diagnosis text NOT NULL, created_at timestamp without time zone NOT NULL);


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

CREATE TABLE pruebas_funcionamiento (id integer NOT NULL, ticket_id integer NOT NULL, technician_id integer NOT NULL, result text NOT NULL, passed smallint NOT NULL, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: pruebas_funcionamiento

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: rate_limit
-- --------------------------------------------------------

CREATE TABLE rate_limit (id integer NOT NULL, ip character varying(45) NOT NULL, action character varying(50) NOT NULL, request_time timestamp without time zone NOT NULL);


-- Datos de la tabla: rate_limit

INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (541, '::1', 'login', '2026-07-26 19:11:31.323439');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (542, '::1', 'login', '2026-07-26 19:11:36.663074');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (543, '::1', 'login', '2026-07-26 19:13:01.544084');



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id integer NOT NULL, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_logs

INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (182, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-26 19:11:36.666706');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (183, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 19:13:01.649801');



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id integer NOT NULL, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: tickets

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: users
-- --------------------------------------------------------

CREATE TABLE users (id integer NOT NULL, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL, session_token character varying(128));


-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token") VALUES (3, 'admin', '$2y$10$cNmdp3GOLmyvYQN0R8/qAO9ZOfuwm6904mQaSwceHDuI0U.QyAx3i', NULL, 0, 1, '2026-07-26 19:12:51.247682', '2026-07-26 19:12:51.247682', '63c577699e2ca2320c806510b6b3727db5d07e85207a0107e41a5931067949fe');



