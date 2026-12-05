-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-08-02 20:25:42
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
-- Tabla: users
-- --------------------------------------------------------

CREATE TABLE users (id integer NOT NULL, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL, session_token character varying(128), full_name character varying(120) NOT NULL, role character varying(20) NOT NULL);


-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (4, 'jperez', '$2y$10$IVENfruvpMP2w.PWznKxC.DmkH9SU8j2NhwgY.jf8tLvIbDNqInZe', NULL, 0, 1, '2026-08-02 19:46:44.189358', '2026-08-02 19:54:05.452007', NULL, 'Juan Perez', 'empleado');
INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (1, 'admin', '$2y$10$HM8wP7O8fiS4YgLFHvz2jO9.UHdw1f3F/FjmhrVZSicBQxBHm.zyO', NULL, 0, 1, '2026-07-26 18:37:52.027548', '2026-07-26 18:37:52.027548', '0b22715d2b9ff3266a5ba9cb29e3b32674e81764648a12671d9311e9ba8064f1', 'admin', 'empleado');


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

INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (6, 1, 'crear_usuario', 'Usuario creado: jperez (ID: 4, Rol: empleado) con preguntas de seguridad', '2026-08-02 19:46:44.619291');
INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (7, 4, 'recuperacion_exitosa', 'Contraseña restablecida exitosamente para usuario ID: 4', '2026-08-02 19:54:05.454806');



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

INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (142, '::1', 'login', '2026-08-02 20:24:28.789204');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (143, '::1', 'login', '2026-08-02 20:25:19.980398');



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

CREATE TABLE security_logs (id integer NOT NULL, ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_logs

INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (215, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 21:25:06.804754');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (184, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-26 19:31:09.829741');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (216, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 22:09:59.50125');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (217, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-07-28 23:59:17.427831');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (45, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 19:00:19.823895');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (46, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:39:35.270198');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (47, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:44:44.900787');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (48, '::1', 'recover_password_attempt', '{"ip": "::1", "username": "admin"}', '2026-08-02 19:44:49.298065');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (49, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:44:56.784034');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (50, '::1', 'recover_password_attempt', '{"ip": "::1", "username": "admin"}', '2026-08-02 19:45:00.143758');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (51, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 19:45:58.287068');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (52, '::1', 'successful_login', '{"ip": "::1", "username": "jperez"}', '2026-08-02 19:51:29.230428');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (53, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:53:34.086012');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (54, '::1', 'recover_password_attempt', '{"ip": "::1", "username": "jperez"}', '2026-08-02 19:53:44.977441');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (55, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:53:54.156735');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (56, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:54:05.353289');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (57, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 19:54:14.100409');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (58, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "jperez"}', '2026-08-02 19:54:32.60604');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (59, '::1', 'successful_login', '{"ip": "::1", "username": "jperez"}', '2026-08-02 19:54:38.093402');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (60, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:54:52.909885');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (61, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 19:55:47.427127');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (62, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 19:56:32.75947');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (63, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:01:18.235514');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (64, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:01:22.018637');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (65, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:01:49.664972');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (66, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:01:50.476793');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (67, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:01:52.905471');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (68, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:01:56.350058');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (69, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 20:25:20.078652');



-- --------------------------------------------------------
-- Tabla: security_questions
-- --------------------------------------------------------

CREATE TABLE security_questions (id integer NOT NULL, user_id integer NOT NULL, question_1 text NOT NULL, answer_1 text NOT NULL, question_2 text NOT NULL, answer_2 text NOT NULL, question_3 text NOT NULL, answer_3 text NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: security_questions

INSERT INTO security_questions ("id", "user_id", "question_1", "answer_1", "question_2", "answer_2", "question_3", "answer_3", "created_at", "updated_at") VALUES (1, 4, '¿Cuál es tu deporte favorito?', '$2y$10$ltzAhpWCqj7QlyOHZ5S6Dugs6/w2snmYFQ92ji8UbnwUK8jtUtbDS', '¿Cuál es el nombre de tu mascota?', '$2y$10$PPKf8Cm6iQ4j.CRGHUOrUOIbBTLHNn17hHGG.0qMkBfJe2ow6EKgW', '¿Cuál es tu comida favorita?', '$2y$10$8e3mIDWORSTrbdYNKPfW2u2RAnT8Fpr.b4VNcxqZNlYROxWrBvQgG', '2026-08-02 19:46:44.189358', '2026-08-02 19:46:44.189358');



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id integer NOT NULL, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: tickets

INSERT INTO tickets ("id", "user_id", "technician_id", "subject", "description", "priority", "status", "created_at", "updated_at") VALUES (2, 1, NULL, 'No enciende', 'No enciende', 'media', 'abierto', '2026-07-26 18:47:12.234595', '2026-07-26 18:47:12.234595');



