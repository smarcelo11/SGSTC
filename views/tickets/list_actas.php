<?php
// list_actas.php - Lista de Actas de Entrega
declare(strict_types=1);

require_once __DIR__ . '/../../llave.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

// Validar permisos (solo admin, director o técnico)
$userRole = $_SESSION['role'] ?? 'empleado';
if (!in_array($userRole, ['tecnico', 'admin', 'director'])) {
    header('Location: index.php?error=No tienes permiso');
    exit;
}

// Obtener todas las actas con sus datos
try {
    $stmt = $pdo->query("
        SELECT 
            a.id as acta_id, a.created_at as acta_fecha,
            t.id as ticket_id, t.numero_ticket, t.subject,
            u.username as user_username,
            tec.username as tech_username
        FROM actas_entrega a
        JOIN tickets t ON a.ticket_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        LEFT JOIN users tec ON a.generated_by = tec.id
        ORDER BY a.created_at DESC
    ");
    $actas = $stmt->fetchAll();
} catch (PDOException $e) {
    $actas = [];
}

require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-file-signature mr-2 text-primary"></i> Historial de Actas de Entrega
        </h1>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Actas Generadas</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID Acta</th>
                            <th>Ticket</th>
                            <th>Asunto</th>
                            <th>Usuario</th>
                            <th>Técnico</th>
                            <th>Fecha de Emisión</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($actas)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No hay actas de entrega generadas aún.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($actas as $acta): ?>
                            <tr>
                                <td>#<?php echo $acta['acta_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($acta['numero_ticket'] ?? '#' . $acta['ticket_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($acta['subject']); ?></td>
                                <td><?php echo htmlspecialchars($acta['user_username'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($acta['tech_username'] ?? 'N/A'); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($acta['acta_fecha'])); ?></td>
                                <td>
                                    <a href="view_acta.php?id=<?php echo $acta['ticket_id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> Ver Acta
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