<?php
declare(strict_types=1);

/*
 * Configuración base del sistema.
 * Debe cargarse antes de cualquier salida HTML.
 */

define('TIMEZONE', 'America/Caracas');
date_default_timezone_set(TIMEZONE);

/*
 * Lista de IPs permitidas.
 */
$allowed_ips = [
    '127.0.0.1',
    '::1',
];

/*
 * Cabeceras de seguridad.
 * Idealmente se envían antes de cualquier salida.
 */
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'");

/*
 * Sesión segura.
 */
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');
ini_set('session.cookie_samesite', 'Lax');
session_name('secure_system_session');
session_start();