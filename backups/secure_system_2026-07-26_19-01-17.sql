-- ============================================
-- BACKUP GENERADO AUTOMÁTICAMENTE
-- Fecha: 2026-07-26 19:01:17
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

CREATE TABLE users (id integer NOT NULL, username character varying(50) NOT NULL, password_hash character varying(255) NOT NULL, twofa_secret character varying(255), twofa_enabled smallint NOT NULL, is_active smallint NOT NULL, created_at timestamp without time zone NOT NULL, updated_at timestamp without time zone NOT NULL, session_token character varying(128));


-- Datos de la tabla: users

INSERT INTO users ("id", "username", "password_hash", "twofa_secret", "twofa_enabled", "is_active", "created_at", "updated_at", "session_token") VALUES (2, 'admin', '$2y$10$HM8wP7O8fiS4YgLFHvz2jO9.UHdw1f3F/FjmhrVZSicBQxBHm.zyO', NULL, 0, 1, '2026-07-26 18:37:52.027548', '2026-07-26 18:37:52.027548', 'a2d366c2784049dadf3ca83b344c23cfe707b0565af2212a1f091a40801830a7');



