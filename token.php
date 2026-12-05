<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['session_token'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT session_token FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id']]);
$dbToken = $stmt->fetchColumn();

if (!$dbToken || !hash_equals((string)$dbToken, (string)$_SESSION['session_token'])) {
    $_SESSION = [];
    session_destroy();
    // CAMBIO: en vez de redirigir de inmediato, muestro alerta y espero 5 segundos
    echo '<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Sesión cerrada</title>
    </head>
    <body>
        <script>
            alert("Se ha detectado un ingreso de otro dispositivo, se cerra sesion.");
            setTimeout(function () {
                window.location.href = "logout.php";
            }, 5000);
        </script>
    </body>
    </html>';
    exit;
}