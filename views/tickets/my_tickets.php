<?php
declare(strict_types=1);

// ============================================
// Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/../../llave.php';   // Configuración de sesión
//require_once __DIR__ . '/../../token.php';   // Tokens CSRF

// ============================================
// Configuración general y base de datos
// ============================================
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/models/Ticket.php';

$ticketModel = new Ticket($pdo);
$tickets = $ticketModel->getUserTickets((int) $_SESSION['user_id']);

// ============================================
// VISTAS
// ============================================
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Mis Tickets</h1>
            <a href="create_ticket.php" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
                <i class="fas fa-plus fa-sm text-white-50"></i> Nuevo Ticket
            </a>
    </div>

    <!-- Mensajes de éxito -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php 
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Lista de Tickets</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="ticketsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Asunto</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    No tienes tickets registrados. 
                                    <a href="create_ticket.php">Crear el primero</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td>#<?php echo $ticket['id']; ?></td>
                                <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                <td>
                                    <?php
                                    $badgeClass = [
                                        'baja' => 'badge-success',
                                        'media' => 'badge-warning',
                                        'alta' => 'badge-danger',
                                        'critica' => 'badge-dark'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $badgeClass[$ticket['priority']] ?? 'badge-secondary'; ?>">
                                        <?php echo ucfirst($ticket['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $statusBadge = [
                                        'abierto' => 'badge-primary',
                                        'en_diagnostico' => 'badge-info',
                                        'en_pruebas' => 'badge-warning',
                                        'listo_para_entrega' => 'badge-success',
                                        'cerrado' => 'badge-secondary'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $statusBadge[$ticket['status']] ?? 'badge-secondary'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?></td>
                                <td>
                                    <a href="view_tickets.php?id=<?php echo $ticket['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> Ver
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
// ============================================
// 4. CUARTO: Incluir parte inferior y monitoreo
// ============================================
require_once __DIR__ . '/../../vistas/parte_inferior.php';
require_once __DIR__ . '/../../session_watch.php';
?>