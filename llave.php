<?php
// llave.php - Validación de autenticación
declare(strict_types=1);

// ============================================
// 1. CONFIGURACIÓN Y SESIÓN
// ============================================
require_once __DIR__ . '/config.php';

// Iniciar sesión si no está activa
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ============================================
// 2. VERIFICAR AUTENTICACIÓN BÁSICA
// ============================================
// Detectar cuántos niveles subir para llegar a la raíz
$basePath = '';
$currentPath = dirname($_SERVER['SCRIPT_NAME']);
$segments = explode('/', trim($currentPath, '/'));
$depth = count($segments) - 1;
if ($depth > 0) {
    $basePath = str_repeat('../', $depth);
}

// Verificar si el usuario está autenticado
if (empty($_SESSION['user_authenticated']) || $_SESSION['user_authenticated'] !== true) {
    header('Location: ' . $basePath . 'login.php');
    exit;
}

// ============================================
// 3. VERIFICAR TIEMPO DE INACTIVIDAD
// ============================================
$timeout = 600; // 15 minutos
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header('Location: ' . $basePath . 'login.php?error=sesion_expirada');
    exit;
}

// ============================================
// 4. VERIFICAR SESIÓN ÚNICA (TOKEN EN BD)
// ============================================
// Solo si el usuario tiene user_id y session_token
if (!empty($_SESSION['user_id']) && !empty($_SESSION['session_token'])) {
    require_once __DIR__ . '/db.php';
    
    $stmt = $pdo->prepare("SELECT session_token FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $dbToken = $stmt->fetchColumn();
    
    if (!$dbToken || !hash_equals((string)$dbToken, (string)$_SESSION['session_token'])) {
        $_SESSION = [];
        session_destroy();
        
        // Mostrar alerta y redirigir después de 5 segundos
        echo '<!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Sesión cerrada</title>
            <style>
                body {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    font-family: Arial, sans-serif;
                    background: #f8f9fa;
                    margin: 0;
                }
                .card {
                    background: white;
                    padding: 40px;
                    border-radius: 10px;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
                    text-align: center;
                    max-width: 400px;
                }
                .icon {
                    font-size: 48px;
                    margin-bottom: 15px;
                }
                h2 {
                    color: #e74a3b;
                    margin-bottom: 10px;
                }
                .contador {
                    font-size: 24px;
                    font-weight: bold;
                    color: #e74a3b;
                    margin: 20px 0;
                }
            </style>
        </head>
        <body>
            <div class="card">
                <div class="icon">🔒</div>
                <h2>Sesión cerrada</h2>
                <p>Se ha detectado que iniciaste sesión desde otro dispositivo.</p>
                <p>Serás redirigido al inicio de sesión en:</p>
                <div class="contador" id="contador">5</div>
                <button onclick="window.location.href=\'' . $basePath . 'login.php\'" 
                        style="padding:10px 30px;background:#3498db;color:white;border:none;border-radius:5px;cursor:pointer;">
                    Ir ahora
                </button>
            </div>
            <script>
                let segundos = 5;
                const contador = document.getElementById("contador");
                const intervalo = setInterval(function() {
                    segundos--;
                    contador.textContent = segundos;
                    if (segundos <= 0) {
                        clearInterval(intervalo);
                        window.location.href = "' . $basePath . 'login.php";
                    }
                }, 1000);
            </script>
        </body>
        </html>';
        exit;
    }
}

// ============================================
// 5. ACTUALIZAR TIEMPO DE ÚLTIMA ACTIVIDAD
// ============================================
$_SESSION['last_activity'] = time();

// ============================================
// 6. ASEGURAR QUE EL ROL ESTÉ EN LA SESIÓN
// ============================================
if (isset($_SESSION['user_id']) && !isset($_SESSION['role'])) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $_SESSION['role'] = $stmt->fetchColumn() ?: 'empleado';
}
?>

