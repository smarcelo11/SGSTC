<?php
// recover_password.php - Recuperación de contraseña con preguntas de seguridad
declare(strict_types=1);

// ============================================
// 1. PRIMERO: Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/config.php';

// No requiere autenticación, pero necesitamos sesión para CSRF
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Generar token CSRF si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ============================================
// 2. CONEXIÓN A LA BASE DE DATOS
// ============================================
require_once __DIR__ . '/db.php';

// ============================================
// RATE LIMITING CON FIREWALL
// ============================================
require_once __DIR__ . '/firewall.php';

$firewall = new Firewall($pdo);

// Verificar si la IP está bloqueada
if ($firewall->is_blocked()) {
    http_response_code(403);
    die('Acceso denegado. IP bloqueada.');
}

// Verificar rate limit para recuperación
if (!$firewall->check_rate_limit('recover_password')) {
    http_response_code(429);
    die('Demasiados intentos. Intenta más tarde.');
}

// Registrar evento (opcional)
$firewall->log_event('recover_password_attempt', [
    'ip' => $_SERVER['REMOTE_ADDR'],
    'username' => $_POST['username'] ?? ''
]);

// ============================================
// 3. VARIABLES Y MENSAJES
// ============================================
$message = '';
$messageType = '';
$step = 'username'; // username, questions, reset
$userData = null;
$securityQuestions = null;
$username = '';

// ============================================
// 4. PROCESAR PASOS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // Validar CSRF
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        switch ($action) {
            // ============================================
            // PASO 1: VERIFICAR USUARIO
            // ============================================
            case 'check_username':
                $username = trim($_POST['username'] ?? '');

                if (empty($username)) {
                    $message = 'Por favor, ingresa tu nombre de usuario.';
                    $messageType = 'danger';
                } else {
                    try {
                        // Verificar si el usuario existe
                        $stmt = $pdo->prepare("
                            SELECT id, username, full_name, is_active
                            FROM users 
                            WHERE username = :username
                        ");
                        $stmt->execute([':username' => $username]);
                        $userData = $stmt->fetch();

                        if (!$userData) {
                            $message = 'El usuario "' . htmlspecialchars($username) . '" no existe.';
                            $messageType = 'danger';
                        } elseif ($userData['is_active'] == 0) {
                            $message = 'El usuario "' . htmlspecialchars($username) . '" está desactivado. Contacta al administrador.';
                            $messageType = 'danger';
                        } else {
                            // Verificar si tiene preguntas de seguridad
                            $stmt = $pdo->prepare("
                                SELECT question_1, answer_1, question_2, answer_2, question_3, answer_3
                                FROM security_questions 
                                WHERE user_id = :user_id
                            ");
                            $stmt->execute([':user_id' => $userData['id']]);
                            $questions = $stmt->fetch();

                            if (!$questions) {
                                $message = 'El usuario no tiene preguntas de seguridad configuradas. Contacta al administrador.';
                                $messageType = 'danger';
                            } else {
                                // Guardar usuario y preguntas en sesión
                                $_SESSION['recover_user_id'] = $userData['id'];
                                $_SESSION['recover_username'] = $userData['username'];
                                $_SESSION['recover_questions'] = $questions;
                                
                                $step = 'questions';
                                $message = 'Responde las preguntas de seguridad para verificar tu identidad.';
                                $messageType = 'info';
                            }
                        }
                    } catch (PDOException $e) {
                        $message = 'Error al verificar el usuario: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                }
                break;

            // ============================================
            // PASO 2: VERIFICAR RESPUESTAS
            // ============================================
            case 'verify_answers':
                $answer_1 = trim($_POST['answer_1'] ?? '');
                $answer_2 = trim($_POST['answer_2'] ?? '');
                $answer_3 = trim($_POST['answer_3'] ?? '');

                if (empty($answer_1) || empty($answer_2) || empty($answer_3)) {
                    $message = 'Todas las respuestas son obligatorias.';
                    $messageType = 'danger';
                } else {
                    // Recuperar preguntas de la sesión
                    $questions = $_SESSION['recover_questions'] ?? null;
                    $userId = $_SESSION['recover_user_id'] ?? null;

                    if (!$questions || !$userId) {
                        $message = 'Sesión expirada. Por favor, inicia el proceso nuevamente.';
                        $messageType = 'danger';
                        $step = 'username';
                    } else {
                        // Verificar respuestas usando password_verify
                        $valid = true;
                        
                        if (!password_verify($answer_1, $questions['answer_1'])) {
                            $valid = false;
                        }
                        if (!password_verify($answer_2, $questions['answer_2'])) {
                            $valid = false;
                        }
                        if (!password_verify($answer_3, $questions['answer_3'])) {
                            $valid = false;
                        }

                        if ($valid) {
                            // Generar token de recuperación
                            $resetToken = bin2hex(random_bytes(32));
                            $_SESSION['reset_token'] = $resetToken;
                            $_SESSION['reset_user_id'] = $userId;
                            
                            $step = 'reset';
                            $message = '✅ Identidad verificada. Ahora puedes cambiar tu contraseña.';
                            $messageType = 'success';
                        } else {
                            $message = '❌ Una o más respuestas son incorrectas. Intenta nuevamente.';
                            $messageType = 'danger';
                            
                            // Registrar intento fallido en audit_log
                            try {
                                $auditStmt = $pdo->prepare("
                                    INSERT INTO audit_log (user_id, action, details, created_at)
                                    VALUES (:user_id, :action, :details, NOW())
                                ");
                                $auditStmt->execute([
                                    ':user_id' => $userId,
                                    ':action' => 'recuperacion_fallida',
                                    ':details' => "Intento fallido de recuperación de contraseña para usuario ID: $userId"
                                ]);
                            } catch (PDOException $e) {
                                // Ignorar error de auditoría
                            }
                        }
                    }
                }
                break;

            // ============================================
            // PASO 3: RESTABLECER CONTRASEÑA
            // ============================================
            case 'reset_password':
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                $resetToken = $_POST['reset_token'] ?? '';

                if ($resetToken !== ($_SESSION['reset_token'] ?? '')) {
                    $message = 'Token inválido. Por favor, inicia el proceso nuevamente.';
                    $messageType = 'danger';
                    $step = 'username';
                } elseif (strlen($new_password) < 8) {
                    $message = 'La contraseña debe tener al menos 8 caracteres.';
                    $messageType = 'danger';
                } elseif ($new_password !== $confirm_password) {
                    $message = 'Las contraseñas no coinciden.';
                    $messageType = 'danger';
                } else {
                    try {
                        $userId = $_SESSION['reset_user_id'] ?? 0;
                        
                        if ($userId <= 0) {
                            throw new Exception('Usuario no identificado.');
                        }

                        // Hashear nueva contraseña
                        $passwordHash = password_hash($new_password, PASSWORD_DEFAULT);
                        $sessionToken = bin2hex(random_bytes(32));

                        // Actualizar contraseña
                        $stmt = $pdo->prepare("
                            UPDATE users 
                            SET password_hash = :password_hash,
                                session_token = :session_token,
                                updated_at = NOW()
                            WHERE id = :id
                        ");
                        $stmt->execute([
                            ':password_hash' => $passwordHash,
                            ':session_token' => $sessionToken,
                            ':id' => $userId
                        ]);

                        // Registrar en audit_log
                        $auditStmt = $pdo->prepare("
                            INSERT INTO audit_log (user_id, action, details, created_at)
                            VALUES (:user_id, :action, :details, NOW())
                        ");
                        $auditStmt->execute([
                            ':user_id' => $userId,
                            ':action' => 'recuperacion_exitosa',
                            ':details' => "Contraseña restablecida exitosamente para usuario ID: $userId"
                        ]);

                        // Limpiar sesión de recuperación
                        unset($_SESSION['recover_user_id']);
                        unset($_SESSION['recover_username']);
                        unset($_SESSION['recover_questions']);
                        unset($_SESSION['reset_token']);
                        unset($_SESSION['reset_user_id']);

                        $message = '✅ Contraseña restablecida exitosamente. Ahora puedes iniciar sesión.';
                        $messageType = 'success';
                        $step = 'done';

                    } catch (Exception $e) {
                        $message = 'Error al restablecer la contraseña: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                }
                break;
        }
    }
}

// ============================================
// 5. OBTENER PREGUNTAS PARA MOSTRAR (si estamos en el paso 2)
// ============================================
if ($step === 'questions' && isset($_SESSION['recover_questions'])) {
    $securityQuestions = $_SESSION['recover_questions'];
    $username = $_SESSION['recover_username'] ?? '';
}

// ============================================
// 6. MOSTRAR PÁGINA
// ============================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Recuperar Contraseña - SGSTC</title>

    <!-- Estilos de la plantilla -->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="css/sb-admin-2.min.css" rel="stylesheet">

    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-login {
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            max-width: 500px;
            width: 100%;
            margin: 1rem;
        }
        .login-img {
            max-width: 180px;
            height: auto;
            display: inline-block;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(78, 115, 223, 0.3);
        }
        .login-footer {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eaecf4;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .step-dot {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
            background: #eaecf4;
            color: #6c757d;
            transition: all 0.3s ease;
        }
        .step-dot.active {
            background: #4e73df;
            color: white;
            transform: scale(1.1);
        }
        .step-dot.done {
            background: #1cc88a;
            color: white;
        }
        .step-line {
            flex: 1;
            height: 2px;
            background: #eaecf4;
            align-self: center;
            max-width: 60px;
        }
        .step-line.done {
            background: #1cc88a;
        }
        @media (max-width: 576px) {
            .card-login { margin: 0.5rem; border-radius: 0.5rem; }
            .card-body { padding: 1.5rem !important; }
            .step-dot { width: 30px; height: 30px; font-size: 0.7rem; }
            .step-line { max-width: 30px; }
        }
    </style>
</head>
<body class="bg-gradient-primary">

    <div class="login-container">
        <div class="card card-login o-hidden border-0 shadow-lg animated fadeIn">
            <div class="card-body p-4 p-md-5">

                <!-- Logo -->
                <div class="text-center">
                    <div class="login-logo">
                        <img src="canaima.png" alt="Canaima" class="login-img">
                    </div>
                    <h1 class="h4 text-gray-900 mb-2">Recuperar Contraseña</h1>
                    <p class="text-muted small mb-4">Soporte Técnico Canaima</p>
                </div>

                <!-- Indicador de pasos -->
                <?php if ($step !== 'done'): ?>
                <div class="step-indicator">
                    <div class="step-dot <?php echo $step === 'username' ? 'active' : 'done'; ?>">1</div>
                    <div class="step-line <?php echo $step !== 'username' ? 'done' : ''; ?>"></div>
                    <div class="step-dot <?php echo $step === 'questions' ? 'active' : ($step === 'reset' ? 'done' : ''); ?>">2</div>
                    <div class="step-line <?php echo $step === 'reset' ? 'done' : ''; ?>"></div>
                    <div class="step-dot <?php echo $step === 'reset' ? 'active' : ''; ?>">3</div>
                </div>
                <?php endif; ?>

                <!-- Mensajes -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'info' ? 'info-circle' : 'exclamation-circle'); ?> mr-2"></i>
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- ========================================== -->
                <!-- PASO 1: INGRESAR USUARIO                   -->
                <!-- ========================================== -->
                <?php if ($step === 'username'): ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="action" value="check_username">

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
                                   placeholder="Ingresa tu usuario" 
                                   value="<?php echo htmlspecialchars($username); ?>"
                                   required 
                                   autofocus>
                        </div>
                        <small class="text-muted">Ingresa el nombre de usuario que utilizas para iniciar sesión.</small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-user btn-block btn-login">
                        <i class="fas fa-arrow-right mr-2"></i> Verificar Usuario
                    </button>

                    <div class="text-center mt-3">
                        <a href="login.php" class="small text-primary">
                            <i class="fas fa-arrow-left mr-1"></i> Volver al Login
                        </a>
                    </div>
                </form>
                <?php endif; ?>

                <!-- ========================================== -->
                <!-- PASO 2: PREGUNTAS DE SEGURIDAD             -->
                <!-- ========================================== -->
                <?php if ($step === 'questions' && $securityQuestions): ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="action" value="verify_answers">

                    <div class="alert alert-info small">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Usuario: <strong><?php echo htmlspecialchars($username); ?></strong>
                    </div>

                    <!-- Pregunta 1 -->
                    <div class="form-group">
                        <label class="font-weight-bold small text-primary">
                            <i class="fas fa-question-circle mr-1"></i> Pregunta 1
                        </label>
                        <p class="form-control-plaintext border rounded p-2 bg-light">
                            <?php echo htmlspecialchars($securityQuestions['question_1']); ?>
                        </p>
                        <input type="text" 
                               class="form-control" 
                               name="answer_1" 
                               placeholder="Escribe tu respuesta" 
                               required 
                               autofocus>
                    </div>

                    <!-- Pregunta 2 -->
                    <div class="form-group">
                        <label class="font-weight-bold small text-primary">
                            <i class="fas fa-question-circle mr-1"></i> Pregunta 2
                        </label>
                        <p class="form-control-plaintext border rounded p-2 bg-light">
                            <?php echo htmlspecialchars($securityQuestions['question_2']); ?>
                        </p>
                        <input type="text" 
                               class="form-control" 
                               name="answer_2" 
                               placeholder="Escribe tu respuesta" 
                               required>
                    </div>

                    <!-- Pregunta 3 -->
                    <div class="form-group">
                        <label class="font-weight-bold small text-primary">
                            <i class="fas fa-question-circle mr-1"></i> Pregunta 3
                        </label>
                        <p class="form-control-plaintext border rounded p-2 bg-light">
                            <?php echo htmlspecialchars($securityQuestions['question_3']); ?>
                        </p>
                        <input type="text" 
                               class="form-control" 
                               name="answer_3" 
                               placeholder="Escribe tu respuesta" 
                               required>
                    </div>

                    <button type="submit" class="btn btn-warning btn-user btn-block btn-login">
                        <i class="fas fa-check-circle mr-2"></i> Verificar Respuestas
                    </button>

                    <div class="text-center mt-3">
                        <a href="recover_password.php" class="small text-primary">
                            <i class="fas fa-undo mr-1"></i> Volver a empezar
                        </a>
                    </div>
                </form>
                <?php endif; ?>

                <!-- ========================================== -->
                <!-- PASO 3: NUEVA CONTRASEÑA                  -->
                <!-- ========================================== -->
                <?php if ($step === 'reset'): ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="reset_token" value="<?php echo htmlspecialchars($_SESSION['reset_token'] ?? ''); ?>">

                    <div class="alert alert-success small">
                        <i class="fas fa-check-circle mr-1"></i>
                        Identidad verificada para el usuario: <strong><?php echo htmlspecialchars($_SESSION['recover_username'] ?? ''); ?></strong>
                    </div>

                    <div class="form-group">
                        <label for="new_password">Nueva Contraseña</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-lock text-gray-500"></i>
                                </span>
                            </div>
                            <input type="password" 
                                   class="form-control form-control-user" 
                                   id="new_password" 
                                   name="new_password" 
                                   placeholder="Mínimo 8 caracteres" 
                                   required 
                                   minlength="8" 
                                   autofocus>
                        </div>
                        <small class="text-muted">Mínimo 8 caracteres. Usa mayúsculas, minúsculas y números.</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirmar Contraseña</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-0">
                                    <i class="fas fa-check-circle text-gray-500"></i>
                                </span>
                            </div>
                            <input type="password" 
                                   class="form-control form-control-user" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   placeholder="Repite la nueva contraseña" 
                                   required 
                                   minlength="8">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success btn-user btn-block btn-login">
                        <i class="fas fa-save mr-2"></i> Restablecer Contraseña
                    </button>

                    <div class="text-center mt-3">
                        <a href="recover_password.php" class="small text-primary">
                            <i class="fas fa-undo mr-1"></i> Volver a empezar
                        </a>
                    </div>
                </form>
                <?php endif; ?>

                <!-- ========================================== -->
                <!-- PASO 4: COMPLETADO                         -->
                <!-- ========================================== -->
                <?php if ($step === 'done'): ?>
                <div class="text-center">
                    <div class="mb-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h4 class="text-success">¡Contraseña restablecida!</h4>
                    <p class="text-muted">Tu contraseña ha sido cambiada exitosamente. Ahora puedes iniciar sesión.</p>
                    <div class="mt-4">
                        <a href="login.php" class="btn btn-primary btn-user btn-block btn-login">
                            <i class="fas fa-sign-in-alt mr-2"></i> Ir al Login
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Footer -->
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

    <!-- Scripts -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-focus en el primer campo
            $('input:visible:first').focus();

            // Mostrar/ocultar contraseña (opcional)
            // Puedes agregar un botón para mostrar/ocultar contraseña
        });
    </script>
</body>
</html>