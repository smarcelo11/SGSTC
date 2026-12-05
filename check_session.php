<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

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
    echo json_encode([
        'valid' => false,
        'reason' => 'db_error'
    ]);
    exit;
}

if (empty($_SESSION['user_id']) || empty($_SESSION['session_token'])) {
    echo json_encode([
        'valid' => false,
        'reason' => 'no_session'
    ]);
    exit;
}

$stmt = $pdo->prepare("SELECT session_token FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id']]);
$dbToken = $stmt->fetchColumn();

if (!$dbToken || !hash_equals((string)$dbToken, (string)$_SESSION['session_token'])) {
    echo json_encode([
        'valid' => false,
        'reason' => 'token_mismatch'
    ]);
    exit;
}

echo json_encode([
    'valid' => true
]);