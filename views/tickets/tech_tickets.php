<?php
// tech_tickets.php - Panel de trabajo para técnicos
declare(strict_types=1);

// 1. Configuración y seguridad
require_once __DIR__ . '/../../llave.php';
//require_once __DIR__ . '/../../token.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

// 2. Validar que sea técnico o admin
$userRole = $_SESSION['role'] ?? 'empleado';
if (!in_array($userRole, ['tecnico', 'admin', 'director'])) {
    header('Location: index.php?error=No tienes permiso para acceder aquí');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$message = '';
$messageType = '';

// 3. Procesar acción de "Tomar Ticket"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'take_ticket') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        try {
            // Asignar el ticket al técnico, cambiar estado y calcular tiempo de respuesta (en minutos)
            $stmt = $pdo->prepare("
                UPDATE tickets 
                SET technician_id = :tech_id, 
                    status = 'en_diagnostico', 
                    estado_actual = 'En Diagnóstico',
                    tiempo_respuesta = EXTRACT(EPOCH FROM (NOW() - created_at)) / 60,
                    updated_at = NOW() 
                WHERE id = :id AND status = 'abierto'
            ");
            $stmt->execute([':tech_id' => $userId, ':id' => $ticketId]);

            if ($stmt->rowCount() > 0) {
                // Registrar en auditoría
                $audit = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:uid, 'tomar_ticket', :det, NOW())");
                $audit->execute([':uid' => $userId, ':det' => "Técnico tomó el ticket ID: $ticketId"]);

                $message = '✅ Ticket tomado exitosamente. Ya puedes gestionarlo.';
                $messageType = 'success';
            } else {
                $message = 'El ticket ya fue tomado por otro técnico o no está abierto.';
                $messageType = 'warning';
            }
        } catch (PDOException $e) {
            $message = 'Error al tomar el ticket: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// 4. Obtener tickets de la cola (Abiertos)
try {
    $stmt = $pdo->query("
        SELECT t.id, t.numero_ticket, t.subject, t.priority, t.created_at, u.username as user_username
        FROM tickets t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.status = 'abierto'
        ORDER BY t.priority DESC, t.created_at ASC
    ");
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $tickets = [];
}

// 5. Cargar vista
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Cabecera -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-tools mr-2 text-success"></i> Cola de Tickets
        </h1>
    </div>

    <!-- Mensajes -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <!-- Tabla de Tickets -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Tickets Pendientes por Asignar</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Asunto</th>
                            <th>Creado por</th>
                            <th>Prioridad</th>
                            <th>Fecha</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    No hay tickets pendientes en la cola.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($ticket['numero_ticket'] ?? '#' . $ticket['id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['user_username'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php
                                    $badgeClass = ['baja' => 'badge-success', 'media' => 'badge-warning', 'alta' => 'badge-danger', 'critica' => 'badge-dark'];
                                    ?>
                                    <span class="badge <?php echo $badgeClass[$ticket['priority']] ?? 'badge-secondary'; ?>">
                                        <?php echo ucfirst($ticket['priority']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?></td>
                                <td>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="action" value="take_ticket">
                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('¿Tomar este ticket?');">
                                            <i class="fas fa-hand-paper"></i> Tomar Ticket
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/../../vistas/parte_inferior.php';
require_once __DIR__ . '/../../session_watch.php';
?>