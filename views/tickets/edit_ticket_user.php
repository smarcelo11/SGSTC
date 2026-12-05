<?php
// edit_ticket_user.php - Edición de ticket por parte del usuario
declare(strict_types=1);

// 1. Configuración y seguridad
require_once __DIR__ . '/../../llave.php';
//require_once __DIR__ . '/../../token.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

// 2. Obtener ID del ticket
$ticketId = (int) ($_GET['id'] ?? 0);
if ($ticketId <= 0) {
    header('Location: ../../my_tickets.php?error=ID no válido');
    exit;
}

// 3. Obtener datos del ticket y validar permisos
try {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = :id");
    $stmt->execute([':id' => $ticketId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        header('Location: ../../my_tickets.php?error=Ticket no encontrado');
        exit;
    }

    // Seguridad: Solo el dueño y si está abierto puede editar
    $userId = (int) $_SESSION['user_id'];
    if ($ticket['user_id'] !== $userId || $ticket['status'] !== 'abierto') {
        header('Location: ../../my_tickets.php?error=No tienes permiso para editar este ticket');
        exit;
    }
} catch (PDOException $e) {
    die('Error de BD: ' . $e->getMessage());
}

// 4. Procesar formulario
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (strlen($subject) < 5 || strlen($description) < 10) {
            $message = 'El asunto debe tener al menos 5 caracteres y la descripción 10.';
            $messageType = 'danger';
        } else {
            try {
                // Actualizar solo asunto y descripción
                $stmt = $pdo->prepare("UPDATE tickets SET subject = :subject, description = :description, updated_at = NOW() WHERE id = :id");
                $stmt->execute([
                    ':subject' => $subject,
                    ':description' => $description,
                    ':id' => $ticketId
                ]);

                // Registrar en auditoría
                $auditStmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:user_id, 'editar_ticket_usuario', :details, NOW())");
                $auditStmt->execute([':user_id' => $userId, ':details' => "Usuario editó ticket #$ticketId"]);

                $_SESSION['success_message'] = 'Ticket actualizado correctamente.';
                header('Location: view_tickets.php?id=' . $ticketId);
                exit;

            } catch (PDOException $e) {
                $message = 'Error al actualizar: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// 5. Cargar vista
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-edit mr-2 text-warning"></i> Editar Ticket #<?php echo htmlspecialchars($ticket['numero_ticket'] ?? $ticket['id']); ?>
        </h1>
        <a href="view_tickets.php?id=<?php echo $ticketId; ?>" class="btn btn-sm btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Cancelar
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Modificar Datos del Ticket</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <div class="form-group">
                            <label for="subject">Asunto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="subject" name="subject" 
                                   value="<?php echo htmlspecialchars($ticket['subject']); ?>" required minlength="5" maxlength="150">
                        </div>

                        <div class="form-group">
                            <label for="description">Descripción <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="6" required minlength="10"><?php echo htmlspecialchars($ticket['description']); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-warning btn-lg btn-block">
                            <i class="fas fa-save mr-2"></i> Guardar Cambios
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/../../vistas/parte_inferior.php';
require_once __DIR__ . '/../../session_watch.php';
?>