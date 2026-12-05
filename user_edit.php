<?php
// user_edit.php - Editar usuario (solo administradores)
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
//    header('Location: index.php?error=No tienes permiso para editar usuarios');
//    exit;
//}

// ============================================
// 3. CONEXIÓN A LA BASE DE DATOS
// ============================================
require_once __DIR__ . '/db.php';

// ============================================
// 4. OBTENER ID DEL USUARIO
// ============================================
$userId = (int) ($_GET['id'] ?? 0);

if ($userId <= 0) {
    header('Location: users_list.php?error=ID de usuario no válido');
    exit;
}

// ============================================
// 5. OBTENER DATOS DEL USUARIO Y PREGUNTAS DE SEGURIDAD
// ============================================
try {
    // Obtener datos del usuario
    $stmt = $pdo->prepare("
        SELECT id, username, full_name, cedula, email, role, is_active, 
               created_at, updated_at
        FROM users 
        WHERE id = :id
    ");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        header('Location: users_list.php?error=Usuario no encontrado');
        exit;
    }

    // No permitir editar al propio usuario (para evitar auto-bloqueo)
    if ($userId === (int) $_SESSION['user_id']) {
        header('Location: users_list.php?error=No puedes editar tu propio usuario');
        exit;
    }

    // Obtener preguntas de seguridad
    $stmt = $pdo->prepare("
        SELECT id, question_1, answer_1, question_2, answer_2, question_3, answer_3
        FROM security_questions 
        WHERE user_id = :user_id
    ");
    $stmt->execute([':user_id' => $userId]);
    $securityQuestions = $stmt->fetch();

} catch (PDOException $e) {
    http_response_code(500);
    die('Error al obtener los datos: ' . $e->getMessage());
}

// ============================================
// 6. PROCESAR FORMULARIO
// ============================================
$message = '';
$messageType = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Validar CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        switch ($action) {
            // ============================================
            // CAMBIAR CONTRASEÑA
            // ============================================
            case 'update_password':
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';

                if (empty($new_password) || strlen($new_password) < 8) {
                    $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
                }
                if ($new_password !== $confirm_password) {
                    $errors[] = 'Las contraseñas no coinciden.';
                }

                if (empty($errors)) {
                    try {
                        $passwordHash = password_hash($new_password, PASSWORD_DEFAULT);
                        $sessionToken = bin2hex(random_bytes(32));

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

                        $auditStmt = $pdo->prepare("
                            INSERT INTO audit_log (user_id, action, details, created_at)
                            VALUES (:user_id, :action, :details, NOW())
                        ");
                        $auditStmt->execute([
                            ':user_id' => $_SESSION['user_id'],
                            ':action' => 'cambiar_contraseña',
                            ':details' => "Contraseña cambiada para usuario: {$user['username']} (ID: $userId)"
                        ]);

                        $message = '✅ Contraseña actualizada exitosamente.';
                        $messageType = 'success';

                        // Forzar cierre de sesión al usuario
                        $stmt = $pdo->prepare("UPDATE users SET session_token = NULL WHERE id = :id");
                        $stmt->execute([':id' => $userId]);

                    } catch (PDOException $e) {
                        $message = 'Error al actualizar contraseña: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                } else {
                    $message = implode('<br>', $errors);
                    $messageType = 'danger';
                }
                break;

            // ============================================
            // CAMBIAR ROL
            // ============================================
            case 'update_role':
                $new_role = $_POST['role'] ?? '';
                $validRoles = ['empleado', 'tecnico', 'admin', 'director'];

                if (!in_array($new_role, $validRoles)) {
                    $errors[] = 'Rol no válido.';
                }

                if (empty($errors)) {
                    try {
                        $stmt = $pdo->prepare("
                            UPDATE users 
                            SET role = :role,
                                updated_at = NOW()
                            WHERE id = :id
                        ");
                        $stmt->execute([
                            ':role' => $new_role,
                            ':id' => $userId
                        ]);

                        $auditStmt = $pdo->prepare("
                            INSERT INTO audit_log (user_id, action, details, created_at)
                            VALUES (:user_id, :action, :details, NOW())
                        ");
                        $auditStmt->execute([
                            ':user_id' => $_SESSION['user_id'],
                            ':action' => 'cambiar_rol',
                            ':details' => "Rol cambiado de '{$user['role']}' a '$new_role' para usuario: {$user['username']} (ID: $userId)"
                        ]);

                        $user['role'] = $new_role;
                        $message = '✅ Rol actualizado exitosamente.';
                        $messageType = 'success';

                    } catch (PDOException $e) {
                        $message = 'Error al actualizar rol: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                } else {
                    $message = implode('<br>', $errors);
                    $messageType = 'danger';
                }
                break;

            // ============================================
            // ACTIVAR/DESACTIVAR USUARIO
            // ============================================
            case 'toggle_active':
                $new_status = (int) ($_POST['is_active'] ?? 0);

                try {
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET is_active = :is_active,
                            updated_at = NOW()
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':is_active' => $new_status,
                        ':id' => $userId
                    ]);

                    $statusText = $new_status ? 'activado' : 'desactivado';
                    $auditStmt = $pdo->prepare("
                        INSERT INTO audit_log (user_id, action, details, created_at)
                        VALUES (:user_id, :action, :details, NOW())
                    ");
                    $auditStmt->execute([
                        ':user_id' => $_SESSION['user_id'],
                        ':action' => 'toggle_usuario',
                        ':details' => "Usuario {$statusText}: {$user['username']} (ID: $userId)"
                    ]);

                    $user['is_active'] = $new_status;
                    $message = '✅ Usuario ' . ($new_status ? 'activado' : 'desactivado') . ' exitosamente.';
                    $messageType = 'success';

                } catch (PDOException $e) {
                    $message = 'Error al cambiar estado: ' . $e->getMessage();
                    $messageType = 'danger';
                }
                break;
            
            // ============================================
            // MODIFICAR CORREO Y CEDULA
            // ============================================    
            case 'update_contact_info':
                $new_email = trim($_POST['email'] ?? '');
                $new_cedula = trim($_POST['cedula'] ?? '');

                // Validaciones básicas
                if (!empty($new_email) && !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'El correo electrónico no es válido.';
                }
                if (!empty($new_cedula) && !preg_match('/^[0-9]+$/', $new_cedula)) {
                    $errors[] = 'La cédula solo debe contener números.';
                }

                if (empty($errors)) {
                    try {
                        $stmt = $pdo->prepare("
                            UPDATE users 
                            SET email = :email,
                                cedula = :cedula,
                                updated_at = NOW()
                            WHERE id = :id
                        ");
                        $stmt->execute([
                            ':email' => empty($new_email) ? null : $new_email,
                            ':cedula' => empty($new_cedula) ? null : $new_cedula,
                            ':id' => $userId
                        ]);

                        // Registrar en audit_log
                        $auditStmt = $pdo->prepare("
                            INSERT INTO audit_log (user_id, action, details, created_at)
                            VALUES (:user_id, :action, :details, NOW())
                        ");
                        $auditStmt->execute([
                            ':user_id' => $_SESSION['user_id'],
                            ':action' => 'actualizar_contacto',
                            ':details' => "Datos de contacto actualizados para usuario: {$user['username']} (ID: $userId)"
                        ]);

                        $message = '✅ Datos de correo o cedula actualizados exitosamente.';
                        $messageType = 'success';
                        
                        // Actualizar los datos en el array $user para mostrarlos inmediatamente
                        $user['email'] = $new_email;
                        $user['cedula'] = $new_cedula;

                    } catch (PDOException $e) {
                        // Manejar error de duplicado (por si el email o cédula ya existen en otro usuario)
                        if ($e->getCode() == 23505) {
                            $message = 'Error: El correo o la cédula ya están registrados en otro usuario.';
                        } else {
                            $message = 'Error al actualizar datos: ' . $e->getMessage();
                        }
                        $messageType = 'danger';
                    }
                } else {
                    $message = implode('<br>', $errors);
                    $messageType = 'danger';
                }
                break;
            
            // ============================================
            // MODIFICAR PREGUNTAS DE SEGURIDAD 
            // ============================================
            case 'update_security_questions':
                $question_1 = trim($_POST['question_1'] ?? '');
                $answer_1 = trim($_POST['answer_1'] ?? '');
                $question_2 = trim($_POST['question_2'] ?? '');
                $answer_2 = trim($_POST['answer_2'] ?? '');
                $question_3 = trim($_POST['question_3'] ?? '');
                $answer_3 = trim($_POST['answer_3'] ?? '');

                // Validaciones
                if (empty($question_1) || empty($answer_1) || 
                    empty($question_2) || empty($answer_2) || 
                    empty($question_3) || empty($answer_3)) {
                    $errors[] = 'Todas las preguntas y respuestas son obligatorias.';
                }
                if (strlen($answer_1) < 2 || strlen($answer_2) < 2 || strlen($answer_3) < 2) {
                    $errors[] = 'Las respuestas deben tener al menos 2 caracteres.';
                }
                if ($question_1 === $question_2 || $question_1 === $question_3 || $question_2 === $question_3) {
                    $errors[] = 'Las preguntas deben ser diferentes.';
                }

                if (empty($errors)) {
                    try {
                        // Hashear respuestas
                        $hashedAnswer1 = password_hash($answer_1, PASSWORD_DEFAULT);
                        $hashedAnswer2 = password_hash($answer_2, PASSWORD_DEFAULT);
                        $hashedAnswer3 = password_hash($answer_3, PASSWORD_DEFAULT);

                        if ($securityQuestions) {
                            // Actualizar preguntas existentes
                            $stmt = $pdo->prepare("
                                UPDATE security_questions 
                                SET question_1 = :question_1,
                                    answer_1 = :answer_1,
                                    question_2 = :question_2,
                                    answer_2 = :answer_2,
                                    question_3 = :question_3,
                                    answer_3 = :answer_3,
                                    updated_at = NOW()
                                WHERE user_id = :user_id
                            ");
                            $stmt->execute([
                                ':question_1' => $question_1,
                                ':answer_1' => $hashedAnswer1,
                                ':question_2' => $question_2,
                                ':answer_2' => $hashedAnswer2,
                                ':question_3' => $question_3,
                                ':answer_3' => $hashedAnswer3,
                                ':user_id' => $userId
                            ]);
                        } else {
                            // Crear preguntas si no existen
                            $stmt = $pdo->prepare("
                                INSERT INTO security_questions (
                                    user_id,
                                    question_1, answer_1,
                                    question_2, answer_2,
                                    question_3, answer_3,
                                    created_at, updated_at
                                ) VALUES (
                                    :user_id,
                                    :question_1, :answer_1,
                                    :question_2, :answer_2,
                                    :question_3, :answer_3,
                                    NOW(), NOW()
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
                            $securityQuestions = true;
                        }

                        // Registrar en audit_log
                        $auditStmt = $pdo->prepare("
                            INSERT INTO audit_log (user_id, action, details, created_at)
                            VALUES (:user_id, :action, :details, NOW())
                        ");
                        $auditStmt->execute([
                            ':user_id' => $_SESSION['user_id'],
                            ':action' => 'actualizar_preguntas_seguridad',
                            ':details' => "Preguntas de seguridad actualizadas para usuario: {$user['username']} (ID: $userId)"
                        ]);

                        $message = '✅ Preguntas de seguridad actualizadas exitosamente.';
                        $messageType = 'success';

                        // Recargar preguntas para mostrarlas actualizadas
                        $stmt = $pdo->prepare("
                            SELECT id, question_1, answer_1, question_2, answer_2, question_3, answer_3
                            FROM security_questions 
                            WHERE user_id = :user_id
                        ");
                        $stmt->execute([':user_id' => $userId]);
                        $securityQuestions = $stmt->fetch();

                    } catch (PDOException $e) {
                        $message = 'Error al actualizar preguntas de seguridad: ' . $e->getMessage();
                        $messageType = 'danger';
                    }
                } else {
                    $message = implode('<br>', $errors);
                    $messageType = 'danger';
                }
                break;
        }
    }
}

// ============================================
// 7. INCLUIR VISTAS
// ============================================
require_once __DIR__ . '/vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user-edit mr-2 text-primary"></i>
            Editar Usuario
        </h1>
        <div>
            <a href="users_list.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver a la lista
            </a>
        </div>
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

    <!-- ========================================== -->
    <!-- INFORMACIÓN DEL USUARIO                   -->
    <!-- ========================================== -->
    <div class="row">
        <!-- Columna izquierda: Información del usuario -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-user mr-2"></i> Información del Usuario
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-user-circle fa-5x text-gray-300"></i>
                    </div>
                    <table class="table table-bordered">
                        <tr>
                            <th>ID</th>
                            <td>#<?php echo $user['id']; ?></td>
                        </tr>
                        <tr>
                            <th>Usuario</th>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        </tr>
                        <tr>
                            <th>Nombre completo</th>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        </tr>
                        <th>Cédula</th>
                            <td><?php echo !empty($user['cedula']) ? htmlspecialchars($user['cedula']) : '<span class="text-muted">Nulo</span>'; ?></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td><?php echo !empty($user['email']) ? htmlspecialchars($user['email']) : '<span class="text-muted">Nulo</span>'; ?></td>
                        </tr>     
                        <tr>
                            <th>Rol</th>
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
                        </tr>
                        <tr>
                            <th>Estado</th>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge badge-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Fecha de creación</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <th>Última actualización</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($user['updated_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Columna derecha: Acciones de administración -->
        <div class="col-lg-8">
            <!-- Cambiar contraseña -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-key mr-2"></i> Cambiar Contraseña
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="update_password">

                        <div class="form-group">
                            <label for="new_password">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Ingresa la nueva contraseña" required minlength="8">
                            <small class="text-muted">Mínimo 8 caracteres</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirmar Contraseña</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirma la nueva contraseña" required minlength="8">
                        </div>

                        <button type="submit" class="btn btn-warning btn-user btn-block">
                            <i class="fas fa-sync-alt mr-2"></i> Cambiar Contraseña
                        </button>
                    </form>
                </div>
            </div>

            <!-- Cambiar rol y estado -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-cog mr-2"></i> Configuración del Usuario
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Cambiar rol -->
                        <div class="col-md-4 mb-3">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="update_role">

                                <div class="form-group">
                                    <label for="role">Cambiar Rol</label>
                                    <select class="form-control" id="role" name="role">
                                        <option value="empleado" <?php echo $user['role'] === 'empleado' ? 'selected' : ''; ?>>Empleado</option>
                                        <option value="tecnico" <?php echo $user['role'] === 'tecnico' ? 'selected' : ''; ?>>Técnico</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                        <option value="director" <?php echo $user['role'] === 'director' ? 'selected' : ''; ?>>Director</option>
                                    </select>
                                </div>

                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-save mr-2"></i> Cambiar Rol
                                </button>
                            </form>
                        </div>

                        <!-- Activar/Desactivar -->
                        <div class="col-md-4 mb-3">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="is_active" value="<?php echo $user['is_active'] ? 0 : 1; ?>">

                                <div class="form-group">
                                    <label>Estado actual</label>
                                    <div class="form-control-plaintext">
                                        <?php if ($user['is_active']): ?>
                                            <span class="badge badge-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-block <?php echo $user['is_active'] ? 'btn-danger' : 'btn-success'; ?>">
                                    <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check-circle'; ?> mr-2"></i>
                                    <?php echo $user['is_active'] ? 'Desactivar Usuario' : 'Activar Usuario'; ?>
                                </button>
                            </form>
                        </div>
                        
                        <!-- Actualizar Email y Cédula -->
                        <div class="col-md-4 mb-3">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="update_contact_info">

                                <div class="form-group">
                                    <label for="email">Correo Electrónico</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" placeholder="correo@ejemplo.com">
                                </div>
                                
                                <div class="form-group">
                                    <label for="cedula">Cédula</label>
                                    <input type="text" class="form-control" id="cedula" name="cedula" value="<?php echo htmlspecialchars($user['cedula'] ?? ''); ?>" placeholder="12345678">
                                </div>

                                <button type="submit" class="btn btn-info btn-block">
                                    <i class="fas fa-envelope mr-2"></i> Actualizar Datos
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- PREGUNTAS DE SEGURIDAD (NUEVO)             -->
            <!-- ========================================== -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-shield-alt mr-2"></i> Preguntas de Seguridad
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="update_security_questions">

                        <div class="alert alert-info small">
                            <i class="fas fa-info-circle mr-1"></i>
                            Estas preguntas se utilizan para verificar la identidad del usuario en caso de recuperación de contraseña.
                            <?php if ($securityQuestions): ?>
                                <span class="badge badge-success ml-2">Configuradas</span>
                            <?php else: ?>
                                <span class="badge badge-warning ml-2">No configuradas</span>
                            <?php endif; ?>
                        </div>

                        <!-- Pregunta 1 -->
                        <div class="form-group">
                            <label for="question_1">Pregunta de seguridad 1 <span class="text-danger">*</span></label>
                            <select class="form-control" id="question_1" name="question_1" required>
                                <option value="">Selecciona una pregunta</option>
                                <option value="¿Cuál es el nombre de tu mascota?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es el nombre de tu mascota?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mascota?</option>
                                <option value="¿Cuál es el nombre de tu mejor amigo de la infancia?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es el nombre de tu mejor amigo de la infancia?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
                                <option value="¿Cuál es el nombre de tu madre soltera?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es el nombre de tu madre soltera?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre soltera?</option>
                                <option value="¿Cuál es el nombre de tu primera escuela?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es el nombre de tu primera escuela?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera escuela?</option>
                                <option value="¿Cuál es tu comida favorita?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es tu comida favorita?') ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                <option value="¿Cuál es tu libro favorito?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es tu libro favorito?') ? 'selected' : ''; ?>>¿Cuál es tu libro favorito?</option>
                                <option value="¿Cuál es tu película favorita?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es tu película favorita?') ? 'selected' : ''; ?>>¿Cuál es tu película favorita?</option>
                                <option value="¿Cuál es el nombre de tu primer amor?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es el nombre de tu primer amor?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primer amor?</option>
                                <option value="¿Cuál es tu deporte favorito?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es tu deporte favorito?') ? 'selected' : ''; ?>>¿Cuál es tu deporte favorito?</option>
                                <option value="¿Cuál es el nombre de tu ciudad natal?" <?php echo ($securityQuestions && $securityQuestions['question_1'] === '¿Cuál es el nombre de tu ciudad natal?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu ciudad natal?</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="answer_1">Respuesta 1 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="answer_1" 
                                   name="answer_1" 
                                   placeholder="Respuesta a la pregunta 1" 
                                   value=""
                                   required 
                                   minlength="2" 
                                   maxlength="100">
                            <?php if ($securityQuestions): ?>
                                <small class="text-muted">Deja en blanco para mantener la respuesta actual.</small>
                            <?php endif; ?>
                        </div>

                        <!-- Pregunta 2 -->
                        <div class="form-group">
                            <label for="question_2">Pregunta de seguridad 2 <span class="text-danger">*</span></label>
                            <select class="form-control" id="question_2" name="question_2" required>
                                <option value="">Selecciona una pregunta</option>
                                <option value="¿Cuál es el nombre de tu mascota?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es el nombre de tu mascota?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mascota?</option>
                                <option value="¿Cuál es el nombre de tu mejor amigo de la infancia?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es el nombre de tu mejor amigo de la infancia?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
                                <option value="¿Cuál es el nombre de tu madre soltera?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es el nombre de tu madre soltera?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre soltera?</option>
                                <option value="¿Cuál es el nombre de tu primera escuela?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es el nombre de tu primera escuela?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera escuela?</option>
                                <option value="¿Cuál es tu comida favorita?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es tu comida favorita?') ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                <option value="¿Cuál es tu libro favorito?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es tu libro favorito?') ? 'selected' : ''; ?>>¿Cuál es tu libro favorito?</option>
                                <option value="¿Cuál es tu película favorita?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es tu película favorita?') ? 'selected' : ''; ?>>¿Cuál es tu película favorita?</option>
                                <option value="¿Cuál es el nombre de tu primer amor?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es el nombre de tu primer amor?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primer amor?</option>
                                <option value="¿Cuál es tu deporte favorito?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es tu deporte favorito?') ? 'selected' : ''; ?>>¿Cuál es tu deporte favorito?</option>
                                <option value="¿Cuál es el nombre de tu ciudad natal?" <?php echo ($securityQuestions && $securityQuestions['question_2'] === '¿Cuál es el nombre de tu ciudad natal?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu ciudad natal?</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="answer_2">Respuesta 2 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="answer_2" 
                                   name="answer_2" 
                                   placeholder="Respuesta a la pregunta 2" 
                                   value=""
                                   required 
                                   minlength="2" 
                                   maxlength="100">
                            <?php if ($securityQuestions): ?>
                                <small class="text-muted">Deja en blanco para mantener la respuesta actual.</small>
                            <?php endif; ?>
                        </div>

                        <!-- Pregunta 3 -->
                        <div class="form-group">
                            <label for="question_3">Pregunta de seguridad 3 <span class="text-danger">*</span></label>
                            <select class="form-control" id="question_3" name="question_3" required>
                                <option value="">Selecciona una pregunta</option>
                                <option value="¿Cuál es el nombre de tu mascota?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es el nombre de tu mascota?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mascota?</option>
                                <option value="¿Cuál es el nombre de tu mejor amigo de la infancia?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es el nombre de tu mejor amigo de la infancia?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
                                <option value="¿Cuál es el nombre de tu madre soltera?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es el nombre de tu madre soltera?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre soltera?</option>
                                <option value="¿Cuál es el nombre de tu primera escuela?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es el nombre de tu primera escuela?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera escuela?</option>
                                <option value="¿Cuál es tu comida favorita?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es tu comida favorita?') ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                <option value="¿Cuál es tu libro favorito?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es tu libro favorito?') ? 'selected' : ''; ?>>¿Cuál es tu libro favorito?</option>
                                <option value="¿Cuál es tu película favorita?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es tu película favorita?') ? 'selected' : ''; ?>>¿Cuál es tu película favorita?</option>
                                <option value="¿Cuál es el nombre de tu primer amor?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es el nombre de tu primer amor?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primer amor?</option>
                                <option value="¿Cuál es tu deporte favorito?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es tu deporte favorito?') ? 'selected' : ''; ?>>¿Cuál es tu deporte favorito?</option>
                                <option value="¿Cuál es el nombre de tu ciudad natal?" <?php echo ($securityQuestions && $securityQuestions['question_3'] === '¿Cuál es el nombre de tu ciudad natal?') ? 'selected' : ''; ?>>¿Cuál es el nombre de tu ciudad natal?</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="answer_3">Respuesta 3 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="answer_3" 
                                   name="answer_3" 
                                   placeholder="Respuesta a la pregunta 3" 
                                   value=""
                                   required 
                                   minlength="2" 
                                   maxlength="100">
                            <?php if ($securityQuestions): ?>
                                <small class="text-muted">Deja en blanco para mantener la respuesta actual.</small>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-user btn-block">
                            <i class="fas fa-save mr-2"></i> Actualizar Preguntas de Seguridad
                        </button>
                    </form>
                </div>
            </div>

            <!-- Acciones adicionales -->
            <div class="card shadow mb-4 border-left-danger">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-danger">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Zona de Riesgo
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <form method="POST" action="users_list.php" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este usuario? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-block">
                                    <i class="fas fa-trash mr-2"></i> Eliminar Usuario
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <a href="logout_user.php?id=<?php echo $user['id']; ?>" class="btn btn-warning btn-block" onclick="return confirm('¿Forzar cierre de sesión de este usuario?');">
                                <i class="fas fa-sign-out-alt mr-2"></i> Forzar Cierre de Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/vistas/parte_inferior.php';
require_once __DIR__ . '/session_watch.php';
?>