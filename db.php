<?php
declare(strict_types=1);

// ============================================
// database.php - Conexión a la base de datos
// ============================================

// Incluir configuración primero (para usar constantes)
require_once __DIR__ . '/config.php';

// Configuración de la base de datos
$dsn = 'pgsql:host=localhost;port=5433;dbname=secure_system';
$dbUser = 'postgres';
$dbPass = 'ocarina1234';

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('Error de conexión a la base de datos: ' . $e->getMessage());
}

// Opcional: Guardar la conexión en una variable global para facilitar el acceso
// O simplemente usar $pdo directamente
?>
