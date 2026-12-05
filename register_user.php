<?php
// register_user.php - Registrar nuevos usuarios con preguntas de seguridad
declare(strict_types=1);

// ============================================
// 1. PRIMERO: Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/llave.php';
//require_once __DIR__ . '/token.php';
require_once __DIR__ . '/config.php';

//// ============================================
//// 2. VERIFICAR PERMISOS (solo administradores)
//// ============================================
//if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'director') {
//    header('Location: index.php?error=No tienes permiso para registrar usuarios');
//    exit;
//}

// ============================================
// 3. CONEXIÓN A LA BASE DE DATOS
// ============================================
require_once __DIR__ . '/db.php';

// ============================================
// 4. PROCESAR FORMULARIO
// ============================================
$message = '';
$messageType = '';
$formData = [
    'username' => '',
    'full_name' => '',
    'cedula' => '', 
    'email' => '',
    'role' => 'empleado',
    'password' => '',
    'password_confirm' => '',
    'is_active' => 1,
    'question_1' => '',
    'answer_1' => '',
    'question_2' => '',
    'answer_2' => '',
    'question_3' => '',
    'answer_3' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    // Validar CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        // Recoger datos
        $username = trim($_POST['username'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $cedula = trim($_POST['cedula'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'empleado');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $twofa_enabled = isset($_POST['twofa_enabled']) ? 1 : 0;
        
        // Preguntas de seguridad
        $question_1 = trim($_POST['question_1'] ?? '');
        $answer_1 = trim($_POST['answer_1'] ?? '');
        $question_2 = trim($_POST['question_2'] ?? '');
        $answer_2 = trim($_POST['answer_2'] ?? '');
        $question_3 = trim($_POST['question_3'] ?? '');
        $answer_3 = trim($_POST['answer_3'] ?? '');

        // Validaciones
        $errors = [];

        // Usuario
        if (empty($username) || strlen($username) < 3) {
            $errors[] = 'El usuario debe tener al menos 3 caracteres.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'El usuario solo puede contener letras, números y guiones bajos.';
        }

        // Nombre completo
        if (empty($full_name) || strlen($full_name) < 3) {
            $errors[] = 'El nombre completo debe tener al menos 3 caracteres.';
        }
        
        // Cédula
        if (empty($cedula)) {
            $errors[] = 'La cédula es obligatoria.';
        } elseif (!preg_match('/^[0-9]+$/', $cedula)) {
            $errors[] = 'La cédula solo debe contener números.';
        }

        // Email
        if (empty($email)) {
            $errors[] = 'El correo electrónico es obligatorio.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no es válido.';
        }
        
        // Contraseña
        if (strlen($password) < 8) {
            $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if ($password !== $password_confirm) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        // Rol
        $validRoles = ['empleado', 'tecnico', 'admin', 'director'];
        if (!in_array($role, $validRoles)) {
            $errors[] = 'Rol no válido.';
        }

        // Preguntas de seguridad
        if (empty($question_1) || empty($answer_1)) {
            $errors[] = 'La pregunta de seguridad 1 y su respuesta son obligatorias.';
        }
        if (empty($question_2) || empty($answer_2)) {
            $errors[] = 'La pregunta de seguridad 2 y su respuesta son obligatorias.';
        }
        if (empty($question_3) || empty($answer_3)) {
            $errors[] = 'La pregunta de seguridad 3 y su respuesta son obligatorias.';
        }
        if (strlen($answer_1) < 2 || strlen($answer_2) < 2 || strlen($answer_3) < 2) {
            $errors[] = 'Las respuestas deben tener al menos 2 caracteres.';
        }

        // Verificar que las preguntas sean diferentes
        if ($question_1 === $question_2 || $question_1 === $question_3 || $question_2 === $question_3) {
            $errors[] = 'Las preguntas de seguridad deben ser diferentes.';
        }
        
        // Verificar si el usuario ya existe
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email OR cedula = :cedula");
            $stmt->execute([':username' => $username, ':email' => $email, ':cedula' => $cedula]);
            if ($stmt->fetch()) {
                $errors[] = 'El usuario, correo o cédula ya están registrados.';
            }
        }

        // Si no hay errores, registrar
        if (empty($errors)) {
            try {
                // Iniciar transacción
                $pdo->beginTransaction();

                // Insertar usuario
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $sessionToken = bin2hex(random_bytes(32));

                $stmt = $pdo->prepare("
                    INSERT INTO users (
                        id,
                        username,
                        password_hash,
                        full_name,
                        cedula,
                        email,
                        role,
                        twofa_secret,
                        twofa_enabled,
                        is_active,
                        session_token,
                        created_at,
                        updated_at
                    ) VALUES (
                        DEFAULT,
                        :username,
                        :password_hash,
                        :full_name,
                        :cedula,
                        :email,
                        :role,
                        :twofa_secret,
                        :twofa_enabled,
                        :is_active,
                        :session_token,
                        NOW(),
                        NOW()
                    )
                ");

                $stmt->execute([
                    ':username' => $username,
                    ':password_hash' => $passwordHash,
                    ':full_name' => $full_name,
                    ':cedula' => $cedula,
                    ':email' => $email,
                    ':role' => $role,
                    ':twofa_secret' => null,
                    ':twofa_enabled' => $twofa_enabled,
                    ':is_active' => $is_active,
                    ':session_token' => $sessionToken
                ]);

                $userId = $pdo->lastInsertId();

                // Insertar preguntas de seguridad
                $hashedAnswer1 = password_hash($answer_1, PASSWORD_DEFAULT);
                $hashedAnswer2 = password_hash($answer_2, PASSWORD_DEFAULT);
                $hashedAnswer3 = password_hash($answer_3, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO security_questions (
                        user_id,
                        question_1,
                        answer_1,
                        question_2,
                        answer_2,
                        question_3,
                        answer_3,
                        created_at,
                        updated_at
                    ) VALUES (
                        :user_id,
                        :question_1,
                        :answer_1,
                        :question_2,
                        :answer_2,
                        :question_3,
                        :answer_3,
                        NOW(),
                        NOW()
                    )
                ");

                $stmt->execute([
                    ':user_id' => $userId,
                    ':question_1' => $question_1,
                    ':answer_1' => $hashedAnswer1,
                    ':question_2' => $question_2,
                    ':answer_2' => $hashedAnswer2,
                    ':question_3' => $question_3,
                    ':answer_3' => $hashedAnswer3
                ]);

                // Confirmar transacción
                $pdo->commit();

                // Registrar en audit_log
                $auditStmt = $pdo->prepare("
                    INSERT INTO audit_log (user_id, action, details, created_at)
                    VALUES (:user_id, :action, :details, NOW())
                ");
                $auditStmt->execute([
                    ':user_id' => $_SESSION['user_id'],
                    ':action' => 'crear_usuario',
                    ':details' => "Usuario creado: $username (ID: $userId, Rol: $role) con preguntas de seguridad"
                ]);

                $message = "✅ Usuario '$username' creado exitosamente. ID: $userId";
                $messageType = 'success';

                // Limpiar formulario
                $formData = [
                    'username' => '',
                    'full_name' => '',
                    'cedula' => '',
                    'email' => '',
                    'role' => 'empleado',
                    'password' => '',
                    'password_confirm' => '',
                    'is_active' => 1,
                    'question_1' => '',
                    'answer_1' => '',
                    'question_2' => '',
                    'answer_2' => '',
                    'question_3' => '',
                    'answer_3' => ''
                ];

            } catch (PDOException $e) {
                // Revertir transacción en caso de error
                $pdo->rollBack();
                $message = 'Error al registrar usuario: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } else {
            $message = implode('<br>', $errors);
            $messageType = 'danger';
            // Guardar datos del formulario para rellenar
            $formData = [
                'username' => $username,
                'full_name' => $full_name,
                'role' => $role,
                'password' => '',
                'password_confirm' => '',
                'is_active' => $is_active,
                'question_1' => $question_1,
                'answer_1' => $answer_1,
                'question_2' => $question_2,
                'answer_2' => $answer_2,
                'question_3' => $question_3,
                'answer_3' => $answer_3
            ];
        }
    }
}

// ============================================
// 5. OBTENER LISTA DE USUARIOS (para mostrar)
// ============================================
try {
    $stmt = $pdo->query("
        SELECT id, username, full_name, role, is_active, created_at
        FROM users
        ORDER BY id DESC
        LIMIT 10
    ");
    $recentUsers = $stmt->fetchAll();
} catch (PDOException $e) {
    $recentUsers = [];
}

// ============================================
// 6. VISTAS
// ============================================
require_once __DIR__ . '/vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user-plus mr-2 text-primary"></i> Registrar Usuario
        </h1>
        <a href="index.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver al Dashboard
        </a>
    </div>

    <!-- Mensajes -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Formulario de registro -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-edit mr-2"></i> Datos del Usuario
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="registerForm">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="register">

                        <!-- Usuario -->
                        <div class="form-group">
                            <label for="username">Usuario <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                </div>
                                <input type="text" 
                                       class="form-control" 
                                       id="username" 
                                       name="username" 
                                       placeholder="ej: juan.perez" 
                                       value="<?php echo htmlspecialchars($formData['username']); ?>"
                                       required 
                                       minlength="3" 
                                       maxlength="50"
                                       pattern="[a-zA-Z0-9_]+">
                            </div>
                            <small class="text-muted">Solo letras, números y guiones bajos. Mínimo 3 caracteres.</small>
                        </div>

                        <!-- Nombre completo -->
                        <div class="form-group">
                            <label for="full_name">Nombre completo <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                </div>
                                <input type="text" 
                                       class="form-control" 
                                       id="full_name" 
                                       name="full_name" 
                                       placeholder="ej: Juan Pérez González" 
                                       value="<?php echo htmlspecialchars($formData['full_name']); ?>"
                                       required 
                                       minlength="3" 
                                       maxlength="120">
                            </div>
                        </div>
                        
                        <!-- Campo Cédula -->
                        <div class="form-group">
                            <label for="cedula">Cédula de Identidad <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                </div>
                                <input type="text" 
                                       class="form-control" 
                                       id="cedula" 
                                       name="cedula" 
                                       placeholder="ej: 12345678" 
                                       value="<?php echo htmlspecialchars($formData['cedula'] ?? ''); ?>"
                                       required 
                                       maxlength="20">
                            </div>
                            <small class="text-muted">Solo números, sin puntos ni guiones.</small>
                        </div>
                        
                        <!-- Campo email -->
                        <div class="form-group">
                            <label for="email">Correo Electrónico <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                </div>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           name="email" 
                                           placeholder="ej: juan.perez@canaima.gob.ve" 
                                           value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>"
                                           required 
                                           maxlength="100">
                            </div>
                        </div>
                        
                        <!-- Rol -->
                        <div class="form-group">
                            <label for="role">Rol <span class="text-danger">*</span></label>
                            <select class="form-control" id="role" name="role" required>
                                <option value="empleado" <?php echo $formData['role'] === 'empleado' ? 'selected' : ''; ?>>Empleado</option>
                                <option value="tecnico" <?php echo $formData['role'] === 'tecnico' ? 'selected' : ''; ?>>Técnico</option>
                                <option value="admin" <?php echo $formData['role'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                <option value="director" <?php echo $formData['role'] === 'director' ? 'selected' : ''; ?>>Director</option>
                            </select>
                        </div>

                        <!-- Contraseña -->
                        <div class="form-group">
                            <label for="password">Contraseña <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                </div>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       name="password" 
                                       placeholder="Mínimo 8 caracteres" 
                                       required 
                                       minlength="8">
                            </div>
                            <small class="text-muted">Mínimo 8 caracteres. Incluye mayúsculas, minúsculas y números.</small>
                        </div>

                        <!-- Confirmar contraseña -->
                        <div class="form-group">
                            <label for="password_confirm">Confirmar contraseña <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                                </div>
                                <input type="password" 
                                       class="form-control" 
                                       id="password_confirm" 
                                       name="password_confirm" 
                                       placeholder="Repite la contraseña" 
                                       required 
                                       minlength="8">
                            </div>
                        </div>

                        <!-- Opciones -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" <?php echo $formData['is_active'] ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="is_active">
                                            <i class="fas fa-check-circle text-success mr-1"></i> Activo
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="twofa_enabled" name="twofa_enabled">
                                        <label class="custom-control-label" for="twofa_enabled">
                                            <i class="fas fa-shield-alt text-primary mr-1"></i> 2FA activado
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- PREGUNTAS DE SEGURIDAD                     -->
                        <!-- ========================================== -->
                        <hr>
                        <h6 class="text-primary">
                            <i class="fas fa-shield-alt mr-2"></i> Preguntas de Seguridad
                        </h6>
                        <div class="alert alert-info small">
                            <i class="fas fa-info-circle mr-1"></i>
                            Estas preguntas se utilizarán para verificar tu identidad en caso de recuperación de contraseña.
                        </div>

                        <!-- Pregunta 1 -->
                        <div class="form-group">
                            <label for="question_1">Pregunta de seguridad 1 <span class="text-danger">*</span></label>
                            <select class="form-control" id="question_1" name="question_1" required>
                                <option value="">Selecciona una pregunta</option>
                                <option value="¿Cuál es el nombre de tu mascota?" <?php echo $formData['question_1'] === '¿Cuál es el nombre de tu mascota?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mascota?</option>
                                <option value="¿Cuál es el nombre de tu mejor amigo de la infancia?" <?php echo $formData['question_1'] === '¿Cuál es el nombre de tu mejor amigo de la infancia?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
                                <option value="¿Cuál es el nombre de tu madre soltera?" <?php echo $formData['question_1'] === '¿Cuál es el nombre de tu madre soltera?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre soltera?</option>
                                <option value="¿Cuál es el nombre de tu primera escuela?" <?php echo $formData['question_1'] === '¿Cuál es el nombre de tu primera escuela?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera escuela?</option>
                                <option value="¿Cuál es tu comida favorita?" <?php echo $formData['question_1'] === '¿Cuál es tu comida favorita?' ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                <option value="¿Cuál es tu libro favorito?" <?php echo $formData['question_1'] === '¿Cuál es tu libro favorito?' ? 'selected' : ''; ?>>¿Cuál es tu libro favorito?</option>
                                <option value="¿Cuál es tu película favorita?" <?php echo $formData['question_1'] === '¿Cuál es tu película favorita?' ? 'selected' : ''; ?>>¿Cuál es tu película favorita?</option>
                                <option value="¿Cuál es el nombre de tu primer amor?" <?php echo $formData['question_1'] === '¿Cuál es el nombre de tu primer amor?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primer amor?</option>
                                <option value="¿Cuál es tu deporte favorito?" <?php echo $formData['question_1'] === '¿Cuál es tu deporte favorito?' ? 'selected' : ''; ?>>¿Cuál es tu deporte favorito?</option>
                                <option value="¿Cuál es el nombre de tu ciudad natal?" <?php echo $formData['question_1'] === '¿Cuál es el nombre de tu ciudad natal?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu ciudad natal?</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="answer_1">Respuesta 1 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="answer_1" 
                                   name="answer_1" 
                                   placeholder="Respuesta a la pregunta 1" 
                                   value="<?php echo htmlspecialchars($formData['answer_1']); ?>"
                                   required 
                                   minlength="2" 
                                   maxlength="100">
                        </div>

                        <!-- Pregunta 2 -->
                        <div class="form-group">
                            <label for="question_2">Pregunta de seguridad 2 <span class="text-danger">*</span></label>
                            <select class="form-control" id="question_2" name="question_2" required>
                                <option value="">Selecciona una pregunta</option>
                                <option value="¿Cuál es el nombre de tu mascota?" <?php echo $formData['question_2'] === '¿Cuál es el nombre de tu mascota?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mascota?</option>
                                <option value="¿Cuál es el nombre de tu mejor amigo de la infancia?" <?php echo $formData['question_2'] === '¿Cuál es el nombre de tu mejor amigo de la infancia?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
                                <option value="¿Cuál es el nombre de tu madre soltera?" <?php echo $formData['question_2'] === '¿Cuál es el nombre de tu madre soltera?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre soltera?</option>
                                <option value="¿Cuál es el nombre de tu primera escuela?" <?php echo $formData['question_2'] === '¿Cuál es el nombre de tu primera escuela?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera escuela?</option>
                                <option value="¿Cuál es tu comida favorita?" <?php echo $formData['question_2'] === '¿Cuál es tu comida favorita?' ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                <option value="¿Cuál es tu libro favorito?" <?php echo $formData['question_2'] === '¿Cuál es tu libro favorito?' ? 'selected' : ''; ?>>¿Cuál es tu libro favorito?</option>
                                <option value="¿Cuál es tu película favorita?" <?php echo $formData['question_2'] === '¿Cuál es tu película favorita?' ? 'selected' : ''; ?>>¿Cuál es tu película favorita?</option>
                                <option value="¿Cuál es el nombre de tu primer amor?" <?php echo $formData['question_2'] === '¿Cuál es el nombre de tu primer amor?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primer amor?</option>
                                <option value="¿Cuál es tu deporte favorito?" <?php echo $formData['question_2'] === '¿Cuál es tu deporte favorito?' ? 'selected' : ''; ?>>¿Cuál es tu deporte favorito?</option>
                                <option value="¿Cuál es el nombre de tu ciudad natal?" <?php echo $formData['question_2'] === '¿Cuál es el nombre de tu ciudad natal?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu ciudad natal?</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="answer_2">Respuesta 2 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="answer_2" 
                                   name="answer_2" 
                                   placeholder="Respuesta a la pregunta 2" 
                                   value="<?php echo htmlspecialchars($formData['answer_2']); ?>"
                                   required 
                                   minlength="2" 
                                   maxlength="100">
                        </div>

                        <!-- Pregunta 3 -->
                        <div class="form-group">
                            <label for="question_3">Pregunta de seguridad 3 <span class="text-danger">*</span></label>
                            <select class="form-control" id="question_3" name="question_3" required>
                                <option value="">Selecciona una pregunta</option>
                                <option value="¿Cuál es el nombre de tu mascota?" <?php echo $formData['question_3'] === '¿Cuál es el nombre de tu mascota?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mascota?</option>
                                <option value="¿Cuál es el nombre de tu mejor amigo de la infancia?" <?php echo $formData['question_3'] === '¿Cuál es el nombre de tu mejor amigo de la infancia?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
                                <option value="¿Cuál es el nombre de tu madre soltera?" <?php echo $formData['question_3'] === '¿Cuál es el nombre de tu madre soltera?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre soltera?</option>
                                <option value="¿Cuál es el nombre de tu primera escuela?" <?php echo $formData['question_3'] === '¿Cuál es el nombre de tu primera escuela?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera escuela?</option>
                                <option value="¿Cuál es tu comida favorita?" <?php echo $formData['question_3'] === '¿Cuál es tu comida favorita?' ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                <option value="¿Cuál es tu libro favorito?" <?php echo $formData['question_3'] === '¿Cuál es tu libro favorito?' ? 'selected' : ''; ?>>¿Cuál es tu libro favorito?</option>
                                <option value="¿Cuál es tu película favorita?" <?php echo $formData['question_3'] === '¿Cuál es tu película favorita?' ? 'selected' : ''; ?>>¿Cuál es tu película favorita?</option>
                                <option value="¿Cuál es el nombre de tu primer amor?" <?php echo $formData['question_3'] === '¿Cuál es el nombre de tu primer amor?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primer amor?</option>
                                <option value="¿Cuál es tu deporte favorito?" <?php echo $formData['question_3'] === '¿Cuál es tu deporte favorito?' ? 'selected' : ''; ?>>¿Cuál es tu deporte favorito?</option>
                                <option value="¿Cuál es el nombre de tu ciudad natal?" <?php echo $formData['question_3'] === '¿Cuál es el nombre de tu ciudad natal?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu ciudad natal?</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="answer_3">Respuesta 3 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="answer_3" 
                                   name="answer_3" 
                                   placeholder="Respuesta a la pregunta 3" 
                                   value="<?php echo htmlspecialchars($formData['answer_3']); ?>"
                                   required 
                                   minlength="2" 
                                   maxlength="100">
                        </div>

                        <button type="submit" class="btn btn-primary btn-user btn-block mt-3">
                            <i class="fas fa-user-plus mr-2"></i> Registrar Usuario
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista de usuarios recientes -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-users mr-2"></i> Usuarios recientes
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recentUsers)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            No hay usuarios registrados
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Usuario</th>
                                        <th>Nombre</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentUsers as $user): ?>
                                        <tr>
                                            <td>#<?php echo $user['id']; ?></td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                            <td>
                                                <?php
                                                $roleBadge = [
                                                    'admin' => 'badge-danger',
                                                    'director' => 'badge-primary',
                                                    'tecnico' => 'badge-warning',
                                                    'empleado' => 'badge-success'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $roleBadge[$user['role']] ?? 'badge-secondary'; ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($user['is_active']): ?>
                                                    <span class="badge badge-success">Activo</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/vistas/parte_inferior.php';
require_once __DIR__ . '/session_watch.php';
?>