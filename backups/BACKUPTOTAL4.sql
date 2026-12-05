-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-29 17:40:42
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

INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (1, 1, 'crear_usuario', 'Usuario creado: pperez (ID: 2, Rol: empleado)', '2026-07-29 17:03:20.241098');
INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (2, 1, 'cambiar_contraseña', 'Contraseña cambiada para usuario: pperez (ID: 2)', '2026-07-29 17:21:39.98739');
INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (3, 1, 'cambiar_rol', 'Rol cambiado de ''empleado'' a ''tecnico'' para usuario: pperez (ID: 2)', '2026-07-29 17:21:45.278198');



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
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (1, '::1', 'login', '2026-07-29 16:57:23.228347');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (2, '::1', 'login', '2026-07-29 16:57:29.980194');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (3, '::1', 'login', '2026-07-29 16:57:47.988982');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (4, '::1', 'login', '2026-07-29 16:57:52.738309');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (5, '::1', 'login', '2026-07-29 17:04:34.212026');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (6, '::1', 'login', '2026-07-29 17:04:39.670846');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (7, '::1', 'login', '2026-07-29 17:05:06.540344');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (8, '::1', 'login', '2026-07-29 17:05:12.818874');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (9, '::1', 'login', '2026-07-29 17:05:16.681258');



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id integer NOT NULL, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_logs

INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (215, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 21:25:06.804754');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (184, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 19:31:09.829741');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (216, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 22:09:59.50125');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (217, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 23:59:17.427831');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (2, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-29 16:57:52.829198');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (3, '::1', 'successful_login', '{"ip": "::1", "username": "pperez"}', '2026-07-29 17:04:39.765802');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (4, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-29 17:05:12.91313');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (5, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-29 17:05:16.791335');



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id integer NOT NULL, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: tickets

INSERT INTO tickets ("id", "user_id", "technician_id", "subject", "description", "priority", "status", "created_at", "updated_at") VALUES (2, 1, NULL, 'No enciende', 'No enciende', 'media', 'abierto', '2026-07-26 18:47:12.234595', '2026-07-26 18:47:12.234595');



-- --------------------------------------------------------
-- Tabla: users
-- --------------------------------------------------------

CREATE TABLE users (id integer NOT NULL, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL, session_token character varying(128), full_name character varying(120) NOT NULL, role character varying(20) NOT NULL);


-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (1, 'admin', '$2y$10$HM8wP7O8fiS4YgLFHvz2jO9.UHdw1f3F/FjmhrVZSicBQxBHm.zyO', NULL, 0, 1, '2026-07-26 18:37:52.027548', '2026-07-26 18:37:52.027548', 'f2c7b48535303042cddab36b40d029a301292d7e4516e31732e010eee796ca08', 'admin', 'empleado');
INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (2, 'pperez', '$2y$10$nP1KC.Loz1Xrcoi7.qaUien98ie6L/2lAkhtOF513RQbNkwc5IFeu', NULL, 0, 1, '2026-07-29 17:03:20.239126', '2026-07-29 17:21:45.276635', NULL, 'Pedro Perez', 'tecnico');



