-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-26 19:10:39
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
-- Tabla: tickets
-- --------------------------------------------------------

CREATE TABLE tickets (id integer NOT NULL, user_id integer NOT NULL, technician_id integer, subject character varying(150) NOT NULL, description text NOT NULL, priority character varying(20) NOT NULL, status character varying(20) NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL);


-- Datos de la tabla: tickets

INSERT INTO tickets ("id", "user_id", "technician_id", "subject", "description", "priority", "status", "created_at", "updated_at") VALUES (2, 2, NULL, 'No enciende', 'No enciende', 'media', 'abierto', '2026-07-26 18:47:12.234595', '2026-07-26 18:47:12.234595');



