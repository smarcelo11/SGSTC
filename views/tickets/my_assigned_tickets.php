<?php
// my_assigned_tickets.php - Tickets asignados al técnico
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

// 3. Obtener los tickets asignados a este técnico (que no estén cerrados)
try {
    $stmt = $pdo->prepare("
        SELECT t.id, t.numero_ticket, t.subject, t.priority, t.status, t.created_at, t.updated_at,
               u.username as user_username
        FROM tickets t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.technician_id = :tech_id AND t.status != 'cerrado'
        ORDER BY t.priority DESC, t.created_at ASC
    ");
    $stmt->execute([':tech_id' => $userId]);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $tickets = [];
}

// Procesar la Generación del Acta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generar_acta') {
    $ticketIdActa = (int) ($_POST['ticket_id'] ?? 0);
    
    try {
        // Verificar que el ticket esté listo para entrega
        $stmtCheck = $pdo->prepare("SELECT status FROM tickets WHERE id = :id AND technician_id = :tech_id");
        $stmtCheck->execute([':id' => $ticketIdActa, ':tech_id' => $userId]);
        $statusTicket = $stmtCheck->fetchColumn();

        if ($statusTicket === 'listo_para_entrega') {
            // Insertar el acta en la base de datos
            $stmt = $pdo->prepare("
                INSERT INTO actas_entrega (ticket_id, generated_by, signed, created_at) 
                VALUES (:ticket_id, :generated_by, 0, NOW())
            ");
            $stmt->execute([':ticket_id' => $ticketIdActa, ':generated_by' => $userId]);

            // Cambiar el ticket a "cerrado"
            $stmtUpdate = $pdo->prepare("UPDATE tickets SET status = 'cerrado', estado_actual = 'Cerrado', fecha_cierre = NOW(), updated_at = NOW() WHERE id = :id");
            $stmtUpdate->execute([':id' => $ticketIdActa]);

            // Auditoría
            $audit = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:uid, 'generar_acta', :det, NOW())");
            $audit->execute([':uid' => $userId, ':det' => "Acta de entrega generada para el ticket #$ticketIdActa"]);

            $_SESSION['success_message'] = 'Acta de entrega generada exitosamente. El ticket ha sido cerrado.';
            header('Location: my_assigned_tickets.php');
            exit;
        } else {
            $message = 'El ticket no está en estado "Listo para Entrega".';
            $messageType = 'danger';
        }
    } catch (PDOException $e) {
        $message = 'Error al generar el acta: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// 4. Cargar vista
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Cabecera -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-clipboard-list mr-2 text-primary"></i> Mis Tickets Asignados
        </h1>
        <a href="tech_tickets.php" class="btn btn-sm btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Ir a la Cola de Tickets
        </a>
    </div>
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            <?php 
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- Tabla de Tickets -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Tickets en Proceso</h6>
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
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No tienes tickets asignados en proceso. Ve a la cola para tomar uno.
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
                                <td>
                                    <?php
                                    $statusBadge = ['abierto' => 'badge-primary', 'en_diagnostico' => 'badge-info', 'en_pruebas' => 'badge-warning', 'listo_para_entrega' => 'badge-success', 'cerrado' => 'badge-secondary'];
                                    ?>
                                    <span class="badge <?php echo $statusBadge[$ticket['status']] ?? 'badge-secondary'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?></td>
                                <td>
                                    <!-- Siempre visible para que el técnico pueda seguir trabajando -->
                                    <a href="edit_ticket_tech.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-info mr-1">
                                        <i class="fas fa-tools"></i> Gestionar
                                    </a>

                                    <!-- Solo aparece cuando ya está listo para entrega -->
                                    <?php if ($ticket['status'] === 'listo_para_entrega'): ?>
                                        <form method="POST" action="" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="action" value="generar_acta">
                                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('¿Generar el acta de entrega y cerrar el ticket?');">
                                                <i class="fas fa-file-signature"></i> Generar Acta
                                            </button>
                                        </form>
                                    <?php endif; ?>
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