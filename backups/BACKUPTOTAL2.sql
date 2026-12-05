-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-27 23:29:51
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

INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (3, 4, 'crear_ticket', 'Ticket #3 creado: Equipo defectuoso', '2026-07-27 23:28:11.237014');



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

INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (544, '::1', 'login', '2026-07-26 19:30:01.805796');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (545, '::1', 'login', '2026-07-26 19:30:53.946429');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (546, '::1', 'login', '2026-07-26 19:31:09.735595');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (590, '::1', 'login', '2026-07-27 23:27:08.281902');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (591, '::1', 'login', '2026-07-27 23:27:14.067664');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (592, '::1', 'login', '2026-07-27 23:27:20.410352');



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id integer NOT NULL, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_logs

INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (184, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 19:31:09.829741');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (203, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-27 23:27:14.222941');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (204, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-27 23:27:20.518574');



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id integer NOT NULL, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: tickets

INSERT INTO tickets ("id", "user_id", "technician_id", "subject", "description", "priority", "status", "created_at", "updated_at") VALUES (3, 4, NULL, 'Equipo defectuoso', 'No enciende la pantalla', 'media', 'abierto', '2026-07-27 23:28:11.199391', '2026-07-27 23:28:11.199391');



-- --------------------------------------------------------
-- Tabla: users
-- --------------------------------------------------------

CREATE TABLE users (id integer NOT NULL, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL, session_token character varying(128));


-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token") VALUES (4, 'admin', '$2y$10$l32LRXsgnp3zTgIRqF8BcO1Q3Y30Qh9XJ2sZSfqTZutgDxmqpUvTO', NULL, 0, 1, '2026-07-26 19:31:01.530622', '2026-07-26 19:31:01.530622', '6d94585528a0a5905c5542b4fd829cef4715dd2ad8ee69c074def63c60990c7c');



