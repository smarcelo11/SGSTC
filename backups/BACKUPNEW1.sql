-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-10-02 23:27:24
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

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.actas_entrega_id_seq;
SELECT setval('public.actas_entrega_id_seq', 1, true);
ALTER SEQUENCE public.actas_entrega_id_seq OWNED BY actas_entrega.id;
ALTER TABLE actas_entrega ALTER COLUMN id SET DEFAULT nextval('public.actas_entrega_id_seq');

CREATE TABLE actas_entrega (id integer NOT NULL DEFAULT nextval('actas_entrega_id_seq'::regclass), ticket_id integer NOT NULL, generated_by integer NOT NULL, signed smallint NOT NULL, signed_at timestamp without time zone, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY actas_entrega ADD CONSTRAINT actas_entrega_pkey PRIMARY KEY (id);



-- Datos de la tabla: actas_entrega

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: audit_log
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.audit_log_id_seq;
SELECT setval('public.audit_log_id_seq', 8, true);
ALTER SEQUENCE public.audit_log_id_seq OWNED BY audit_log.id;
ALTER TABLE audit_log ALTER COLUMN id SET DEFAULT nextval('public.audit_log_id_seq');

CREATE TABLE audit_log (id integer NOT NULL DEFAULT nextval('audit_log_id_seq'::regclass), user_id integer, action character varying(100) NOT NULL, details text, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY audit_log ADD CONSTRAINT audit_log_pkey PRIMARY KEY (id);



-- Datos de la tabla: audit_log

INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (6, 1, 'crear_usuario', 'Usuario creado: jperez (ID: 4, Rol: empleado) con preguntas de seguridad', '2026-08-02 19:46:44.619291');
INSERT INTO audit_log ("id", "user_id", "action", "details", "created_at") VALUES (7, 4, 'recuperacion_exitosa', 'Contraseña restablecida exitosamente para usuario ID: 4', '2026-08-02 19:54:05.454806');



-- --------------------------------------------------------
-- Tabla: diagnosticos
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.diagnosticos_id_seq;
SELECT setval('public.diagnosticos_id_seq', 1, true);
ALTER SEQUENCE public.diagnosticos_id_seq OWNED BY diagnosticos.id;
ALTER TABLE diagnosticos ALTER COLUMN id SET DEFAULT nextval('public.diagnosticos_id_seq');

CREATE TABLE diagnosticos (id integer NOT NULL DEFAULT nextval('diagnosticos_id_seq'::regclass), ticket_id integer NOT NULL, technician_id integer NOT NULL, diagnosis text NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY diagnosticos ADD CONSTRAINT diagnosticos_pkey PRIMARY KEY (id);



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

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.pruebas_funcionamiento_id_seq;
SELECT setval('public.pruebas_funcionamiento_id_seq', 1, true);
ALTER SEQUENCE public.pruebas_funcionamiento_id_seq OWNED BY pruebas_funcionamiento.id;
ALTER TABLE pruebas_funcionamiento ALTER COLUMN id SET DEFAULT nextval('public.pruebas_funcionamiento_id_seq');

CREATE TABLE pruebas_funcionamiento (id integer NOT NULL DEFAULT nextval('pruebas_funcionamiento_id_seq'::regclass), ticket_id integer NOT NULL, technician_id integer NOT NULL, result text NOT NULL, passed smallint NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY pruebas_funcionamiento ADD CONSTRAINT pruebas_funcionamiento_pkey PRIMARY KEY (id);



-- Datos de la tabla: pruebas_funcionamiento

-- No hay datos en la tabla



-- --------------------------------------------------------
-- Tabla: rate_limit
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.rate_limit_id_seq;
SELECT setval('public.rate_limit_id_seq', 256, true);
ALTER SEQUENCE public.rate_limit_id_seq OWNED BY rate_limit.id;
ALTER TABLE rate_limit ALTER COLUMN id SET DEFAULT nextval('public.rate_limit_id_seq');

CREATE TABLE rate_limit (id integer NOT NULL DEFAULT nextval('rate_limit_id_seq'::regclass), ip character varying(45) NOT NULL, action character varying(50) NOT NULL, request_time timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY rate_limit ADD CONSTRAINT rate_limit_pkey PRIMARY KEY (id);
CREATE INDEX IF NOT EXISTS idx_rate_limit_ip_action_time ON rate_limit USING btree (ip, action, request_time);



-- Datos de la tabla: rate_limit

INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (142, '::1', 'login', '2026-08-02 20:24:28.789204');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (143, '::1', 'login', '2026-08-02 20:25:19.980398');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (156, '::1', 'login', '2026-08-02 20:35:46.493284');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (157, '::1', 'login', '2026-08-02 20:36:18.868879');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (158, '::1', 'login', '2026-08-02 20:36:46.933887');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (159, '::1', 'login', '2026-08-02 20:36:52.809407');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (160, '::1', 'login', '2026-08-02 20:36:56.964796');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (161, '::1', 'login', '2026-08-02 20:37:04.018456');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (162, '::1', 'login', '2026-08-02 20:37:07.610051');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (163, '::1', 'login', '2026-08-02 20:41:01.566627');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (164, '::1', 'login', '2026-08-02 20:42:39.968709');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (165, '::1', 'login', '2026-08-02 20:43:57.154012');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (166, '::1', 'login', '2026-08-02 20:44:03.429899');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (167, '::1', 'login', '2026-08-02 20:46:43.166322');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (168, '::1', 'login', '2026-08-02 20:47:55.768118');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (169, '::1', 'login', '2026-08-02 20:51:25.426269');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (170, '::1', 'login', '2026-08-02 20:51:30.375359');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (171, '::1', 'login', '2026-08-02 20:54:54.362576');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (172, '::1', 'login', '2026-08-02 21:00:10.12797');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (173, '::1', 'login', '2026-08-02 21:00:52.170972');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (174, '::1', 'login', '2026-08-02 21:03:35.808775');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (175, '::1', 'login', '2026-08-23 20:38:42.844875');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (176, '::1', 'login', '2026-08-23 20:38:49.442792');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (177, '::1', 'login', '2026-08-23 20:38:54.563172');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (178, '::1', 'login', '2026-08-23 20:39:08.054596');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (179, '::1', 'login', '2026-08-23 21:19:24.631165');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (180, '::1', 'login', '2026-08-23 21:19:32.032295');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (181, '::1', 'login', '2026-08-23 21:19:38.693119');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (182, '::1', 'login', '2026-08-23 21:20:26.427434');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (183, '::1', 'login', '2026-08-23 21:29:58.579513');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (184, '::1', 'login', '2026-08-23 21:31:52.457897');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (185, '::1', 'login', '2026-08-23 21:31:53.576583');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (186, '::1', 'login', '2026-08-23 21:31:54.643119');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (187, '::1', 'login', '2026-08-23 21:31:55.346811');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (188, '::1', 'login', '2026-08-23 21:32:04.529899');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (189, '::1', 'login', '2026-08-23 21:32:21.182761');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (190, '::1', 'login', '2026-08-23 21:32:32.718443');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (191, '::1', 'login', '2026-08-23 21:32:43.519708');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (192, '::1', 'login', '2026-08-23 21:32:48.864546');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (193, '::1', 'login', '2026-08-23 21:32:57.83593');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (194, '::1', 'login', '2026-08-23 21:33:03.961591');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (195, '::1', 'login', '2026-08-23 21:34:09.691977');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (196, '::1', 'login', '2026-08-23 21:34:19.079586');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (197, '::1', 'login', '2026-08-23 21:34:35.231031');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (198, '::1', 'login', '2026-08-23 21:34:55.527047');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (199, '::1', 'login', '2026-08-23 21:37:55.086959');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (200, '::1', 'login', '2026-08-23 21:39:47.459011');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (201, '::1', 'login', '2026-08-23 21:45:12.455965');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (202, '::1', 'login', '2026-09-22 20:33:36.830331');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (203, '::1', 'login', '2026-09-22 20:33:44.695307');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (204, '::1', 'login', '2026-09-22 20:34:42.868999');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (205, '::1', 'login', '2026-09-22 20:35:07.485999');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (206, '::1', 'login', '2026-09-22 20:35:12.581735');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (207, '::1', 'login', '2026-09-22 20:39:38.291287');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (208, '::1', 'login', '2026-09-22 20:39:59.991646');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (209, '::1', 'login', '2026-09-22 20:40:05.438878');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (210, '::1', 'login', '2026-09-22 20:40:25.80791');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (211, '::1', 'login', '2026-09-22 20:44:39.626604');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (212, '::1', 'login', '2026-09-22 20:44:46.147227');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (238, '::1', 'login', '2026-09-22 22:42:04.457515');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (239, '::1', 'login', '2026-09-22 22:42:09.827503');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (240, '::1', 'login', '2026-09-22 22:44:19.601104');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (241, '::1', 'login', '2026-09-22 22:44:57.036911');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (242, '::1', 'login', '2026-09-22 22:45:07.375466');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (243, '::1', 'login', '2026-09-22 22:46:02.525739');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (244, '::1', 'login', '2026-09-22 22:50:56.011252');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (245, '::1', 'login', '2026-09-22 22:52:05.616545');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (246, '::1', 'login', '2026-09-22 22:54:01.543577');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (247, '::1', 'login', '2026-10-02 22:23:38.662238');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (248, '::1', 'login', '2026-10-02 22:24:00.90976');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (249, '::1', 'login', '2026-10-02 22:42:18.772689');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (250, '::1', 'login', '2026-10-02 22:42:24.524604');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (251, '::1', 'login', '2026-10-02 22:42:33.622769');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (252, '::1', 'login', '2026-10-02 22:42:39.884002');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (253, '::1', 'login', '2026-10-02 23:03:44.65049');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (254, '::1', 'login', '2026-10-02 23:03:51.376888');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (255, '::1', 'login', '2026-10-02 23:26:38.086135');
INSERT INTO rate_limit ("id", "ip", "action", "request_time") VALUES (256, '::1', 'login', '2026-10-02 23:26:43.330368');



-- --------------------------------------------------------
-- Tabla: security_logs
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.security_logs_id_seq;
SELECT setval('public.security_logs_id_seq', 117, true);
ALTER SEQUENCE public.security_logs_id_seq OWNED BY security_logs.id;
ALTER TABLE security_logs ALTER COLUMN id SET DEFAULT nextval('public.security_logs_id_seq');

CREATE TABLE security_logs (id integer NOT NULL DEFAULT nextval('security_logs_id_seq'::regclass), ip character varying(45) NOT NULL, event_type character varying(100) NOT NULL, details jsonb, created_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY security_logs ADD CONSTRAINT security_logs_pkey PRIMARY KEY (id);
CREATE INDEX IF NOT EXISTS idx_security_logs_ip_time ON security_logs USING btree (ip, created_at);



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
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (76, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 20:36:18.973445');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (77, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "jperez"}', '2026-08-02 20:36:52.908579');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (78, '::1', 'successful_login', '{"ip": "::1", "username": "jperez"}', '2026-08-02 20:36:57.089465');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (79, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:37:05.968199');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (80, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 20:40:49.456424');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (81, '::1', 'recover_password_attempt', '{"ip": "::1", "username": "admin"}', '2026-08-02 20:40:57.257206');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (82, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 20:44:03.523537');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (83, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 20:51:30.467128');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (84, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-02 21:00:10.223038');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (85, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-02 21:03:33.843038');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (86, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-08-23 20:38:49.657301');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (87, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-08-23 20:38:54.653071');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (88, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-23 20:39:08.309763');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (89, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-23 21:19:26.561347');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (90, '::1', 'recover_password_attempt', '{"ip": "::1", "username": "admin"}', '2026-08-23 21:19:30.118343');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (91, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-23 21:19:38.787892');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (92, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-23 21:29:58.671686');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (93, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-23 21:32:32.809776');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (94, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-23 21:32:48.959672');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (95, '::1', 'recover_password_attempt', '{"ip": "::1", "username": ""}', '2026-08-23 21:34:31.140466');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (96, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-08-23 21:39:47.552184');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (97, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-09-22 20:33:45.08144');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (98, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-09-22 20:35:12.68657');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (99, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-09-22 20:40:05.536038');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (100, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-09-22 20:44:46.242115');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (111, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-09-22 22:42:09.920108');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (112, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-10-02 22:24:01.270623');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (113, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-10-02 22:42:24.614783');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (114, '::1', 'failed_login', '{"ip": "::1", "error": "Credenciales inválidas.", "username": "admin"}', '2026-10-02 22:42:33.715586');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (115, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-10-02 22:42:39.976741');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (116, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-10-02 23:03:51.470774');
INSERT INTO security_logs ("id", "ip", "event_type", "details", "created_at") VALUES (117, '::1', 'successful_login', '{"ip": "::1", "username": "admin"}', '2026-10-02 23:26:43.422891');



-- --------------------------------------------------------
-- Tabla: users
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.users_id_seq;
SELECT setval('public.users_id_seq', 4, true);
ALTER SEQUENCE public.users_id_seq OWNED BY users.id;
ALTER TABLE users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq');

CREATE TABLE users (id integer NOT NULL DEFAULT nextval('users_id_seq'::regclass), username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL DEFAULT now(), session_token character varying(128), full_name character varying(120) NOT NULL, role character varying(20) NOT NULL);

ALTER TABLE ONLY users ADD CONSTRAINT users_pkey PRIMARY KEY (id);



-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (4, 'jperez', '$2y$10$IVENfruvpMP2w.PWznKxC.DmkH9SU8j2NhwgY.jf8tLvIbDNqInZe', NULL, 0, 1, '2026-08-02 19:46:44.189358', '2026-08-02 19:54:05.452007', NULL, 'Juan Perez', 'empleado');
INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token", "full_name", "role") VALUES (1, 'admin', '$2y$10$HM8wP7O8fiS4YgLFHvz2jO9.UHdw1f3F/FjmhrVZSicBQxBHm.zyO', NULL, 0, 1, '2026-07-26 18:37:52.027548', '2026-07-26 18:37:52.027548', 'd7d45925381b57b1cf7b8c1d2bd81bf6803bef7454eccdb0bd20bd96682f0437', 'admin', 'empleado');



-- --------------------------------------------------------
-- Tabla: security_questions
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.security_questions_id_seq;
SELECT setval('public.security_questions_id_seq', 1, true);
ALTER SEQUENCE public.security_questions_id_seq OWNED BY security_questions.id;
ALTER TABLE security_questions ALTER COLUMN id SET DEFAULT nextval('public.security_questions_id_seq');

CREATE TABLE security_questions (id integer NOT NULL DEFAULT nextval('security_questions_id_seq'::regclass), user_id integer NOT NULL, question_1 text NOT NULL, answer_1 text NOT NULL, question_2 text NOT NULL, answer_2 text NOT NULL, question_3 text NOT NULL, answer_3 text NOT NULL, created_at timestamp without time zone NOT NULL DEFAULT now(), updated_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY security_questions ADD CONSTRAINT security_questions_pkey PRIMARY KEY (id);
ALTER TABLE ONLY security_questions ADD CONSTRAINT security_questions_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id);
CREATE INDEX IF NOT EXISTS idx_security_questions_question_1 ON security_questions USING btree (question_1);
CREATE INDEX IF NOT EXISTS idx_security_questions_user_id ON security_questions USING btree (user_id);



-- Datos de la tabla: security_questions

INSERT INTO security_questions ("id", "user_id", "question_1", "answer_1", "question_2", "answer_2", "question_3", "answer_3", "created_at", "updated_at") VALUES (1, 4, '¿Cuál es tu deporte favorito?', '$2y$10$ltzAhpWCqj7QlyOHZ5S6Dugs6/w2snmYFQ92ji8UbnwUK8jtUtbDS', '¿Cuál es el nombre de tu mascota?', '$2y$10$PPKf8Cm6iQ4j.CRGHUOrUOIbBTLHNn17hHGG.0qMkBfJe2ow6EKgW', '¿Cuál es tu comida favorita?', '$2y$10$8e3mIDWORSTrbdYNKPfW2u2RAnT8Fpr.b4VNcxqZNlYROxWrBvQgG', '2026-08-02 19:46:44.189358', '2026-08-02 19:46:44.189358');



-- --------------------------------------------------------
-- Tabla: tickets
-- --------------------------------------------------------

-- Secuencia
CREATE SEQUENCE IF NOT EXISTS public.tickets_id_seq;
SELECT setval('public.tickets_id_seq', 1, true);
ALTER SEQUENCE public.tickets_id_seq OWNED BY tickets.id;
ALTER TABLE tickets ALTER COLUMN id SET DEFAULT nextval('public.tickets_id_seq');

CREATE TABLE tickets (id integer NOT NULL DEFAULT nextval('tickets_id_seq'::regclass), user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL DEFAULT now());

ALTER TABLE ONLY tickets ADD CONSTRAINT tickets_pkey PRIMARY KEY (id);



-- Datos de la tabla: tickets

INSERT INTO tickets ("id", "user_id", "technician_id", "subject", "description", "priority", "status", "created_at", "updated_at") VALUES (2, 1, NULL, 'No enciende', 'No enciende', 'media', 'abierto', '2026-07-26 18:47:12.234595', '2026-07-26 18:47:12.234595');



