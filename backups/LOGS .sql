-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-26 18:41:41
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
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id integer NOT NULL, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_logs

INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (175, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-26 18:26:35.87268');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (176, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-26 18:26:40.580695');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (177, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-26 18:28:19.870419');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (178, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-07-26 18:28:26.181198');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (179, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 18:38:22.640728');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (180, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 18:38:37.070907');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (181, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 18:38:59.433537');



