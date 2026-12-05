<?php
// admin_tickets.php - Lista general de todos los tickets (Solo Admin/Director)
declare(strict_types=1);

require_once __DIR__ . '/../../llave.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

// Validar permisos (solo admin o director)
//$userRole = $_SESSION['role'] ?? 'empleado';
//if (!in_array($userRole, ['admin', 'director'])) {
//    header('Location: index.php?error=No tienes permiso');
//    exit;
//}

// Obtener todos los tickets con los datos de los usuarios y técnicos
try {
    $stmt = $pdo->query("
        SELECT 
            t.id, t.numero_ticket, t.subject, t.priority, t.status, t.created_at,
            u.username as user_username,
            tec.username as tech_username
        FROM tickets t
        LEFT JOIN users u ON t.user_id = u.id
        LEFT JOIN users tec ON t.technician_id = tec.id
        ORDER BY t.created_at DESC
    ");
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $tickets = [];
}

require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-ticket-alt mr-2 text-primary"></i> Todos los Tickets del Sistema
        </h1>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Historial General de Tickets</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Asunto</th>
                            <th>Creado por</th>
                            <th>Técnico Asignado</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    No hay tickets registrados en el sistema.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars((string)($ticket['numero_ticket'] ?? '#' . $ticket['id'])); ?></strong></td>
                                <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['user_username'] ?? 'N/A'); ?></td>
                                <td><?php echo !empty($ticket['tech_username']) ? htmlspecialchars($ticket['tech_username']) : '<span class="text-muted">Sin asignar</span>'; ?></td>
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
                                    <a href="view_tickets.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> Ver Detalle
                                    </a>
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