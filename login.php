<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/ip_checker.php';
require_once __DIR__ . '/auth_system.php';
require_once __DIR__ . '/firewall.php';

if (!validate_ip($allowed_ips)) {
    http_response_code(403);
    die('Acceso no autorizado desde tu ubicación.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/db.php';

$auth = new AuthSystem($pdo);
$firewall = new Firewall($pdo);
$firewall->create_tables();

if ($firewall->is_blocked()) {
    http_response_code(403);
    die('Acceso denegado. Tu IP ha sido bloqueada por actividades sospechosas.');
}

if (!$firewall->check_rate_limit('login')) {
    http_response_code(429);
    die('Demasiados intentos de login. Intenta más tarde.');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(400);
        die('Solicitud inválida por token CSRF.');
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $twofaCode = trim((string)($_POST['twofa_code'] ?? ''));

    if ($username === '' || $password === '') {
        $message = 'Usuario y contraseña son obligatorios.';
    } else {
        $result = $auth->authenticate($username, $password, $twofaCode !== '' ? $twofaCode : null);

        if (!empty($result['success'])) {
            session_regenerate_id(true);
            $sessionToken = bin2hex(random_bytes(32));
            $_SESSION['user_authenticated'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['login_time'] = time();
            $_SESSION['session_token'] = $sessionToken;
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['login_time'] = time();

            // CAMBIO: leo el token anterior antes de sobrescribirlo
            $stmtOld = $pdo->prepare("SELECT session_token FROM users WHERE id = :id LIMIT 1");
            $stmtOld->execute([':id' => $result['user']['id']]);
            $oldToken = $stmtOld->fetchColumn();

            // CAMBIO: actualizo el token actual después de registrar la alerta
            $stmt = $pdo->prepare("UPDATE users SET session_token = :token WHERE id = :id");
            $stmt->execute([
                ':token' => $sessionToken,
                ':id' => $result['user']['id']
            ]);

            $firewall->log_event('successful_login', [
                'username' => $username,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]);

            header('Location: index.php');
            exit;
            }
        }

        $message = (string)($result['error'] ?? 'Error de autenticación.');
        $firewall->log_event('failed_login', [
            'username' => $username,
            'error' => $message,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SGSTC - Sistema de Gestión de Soporte Técnico Canaima</title>

    <!-- Estilos de la plantilla -->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="css/sb-admin-2.min.css" rel="stylesheet">

    <!-- Estilos personalizados para el login -->
    <link href="css/custom.css" rel="stylesheet">
</head>
<body class="bg-gradient-primary">

    <div class="login-container">
        <div class="card card-login o-hidden border-0 shadow-lg animated fadeIn">
            <div class="card-body p-5">
                <!-- Icono o logo -->
                <div class="text-center">
                    <div class="login-logo">
                        <img src="canaima.png" alt="Canaima" class="login-img">
                    </div>
                    <h1 class="h4 text-gray-900 mb-2">Sistema de Gestión</h1>
                    <p class="text-muted small mb-4">Soporte Técnico Canaima</p>
                </div>

                <!-- Mensaje de error -->
                <?php if ($message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Formulario -->
                <form class="user" method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                    <!-- Campo Usuario -->
                    <div class="form-group">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-user text-gray-500"></i>
                                </span>
                            </div>
                            <input type="text" 
                                   class="form-control form-control-user" 
                                   name="username" 
                                   placeholder="Usuario" 
                                   required 
                                   autocomplete="username"
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                    </div>

                    <!-- Campo Contraseña -->
                    <div class="form-group">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-lock text-gray-500"></i>
                                </span>
                            </div>
                            <input type="password" 
                                   class="form-control form-control-user" 
                                   name="password" 
                                   placeholder="Contraseña" 
                                   required 
                                   autocomplete="current-password">
                        </div>
                    </div>

                    <!-- Campo 2FA (opcional) -->
                    <div class="form-group">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-shield-alt text-gray-500"></i>
                                </span>
                            </div>
                            <input type="text" 
                                   class="form-control form-control-user twofa-input" 
                                   name="twofa_code" 
                                   placeholder="Código 2FA (opcional)" 
                                   autocomplete="one-time-code">
                        </div>
                        <small class="text-muted">Si tienes 2FA activado, ingresa el código de 6 dígitos</small>
                    </div>

                    <!-- Botón de inicio de sesión -->
                    <button type="submit" class="btn btn-primary btn-user btn-block btn-login">
                        <i class="fas fa-sign-in-alt mr-2"></i> Ingresar
                    </button>
                    <div class="text-center mt-3">
                        <a href="recover_pass.php" class="small text-gray-600">
                            <i class="fas fa-key mr-1"></i> ¿Olvidaste tu Contraseña?
                        </a>
                    </div>
                    
                </form>

                <!-- Footer con información -->
                <div class="login-footer text-center">
                    <div class="d-flex justify-content-between">
                        <span class="small text-muted">
                            <i class="fas fa-shield-alt text-success mr-1"></i> Conexión segura
                        </span>
                        <span class="small text-muted">
                            <i class="fas fa-info-circle text-primary mr-1"></i> v2.0
                        </span>
                    </div>
                    <div class="mt-2">
                        <span class="small text-muted">
                            &copy; <?php echo date('Y'); ?> - Sistema de Soporte Técnico Canaima
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts de la plantilla -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>

    <!-- Scripts adicionales para el login -->
    <script>
        $(document).ready(function() {
            // Auto-focus en el campo de usuario
            $('input[name="username"]').focus();

            // Mostrar/ocultar contraseña (opcional)
            // Puedes agregar un botón para mostrar/ocultar contraseña si lo deseas
        });
    </script>
</body>
</html>
