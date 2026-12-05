<?php
// my_actas.php - Lista de actas del usuario para firmar
declare(strict_types=1);

require_once __DIR__ . '/../../llave.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

$userId = (int) ($_SESSION['user_id'] ?? 0);

// Obtener solo las actas de los tickets que pertenecen a este usuario
try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id as acta_id, a.signed, a.created_at as acta_fecha,
            t.id as ticket_id, t.numero_ticket, t.subject
        FROM actas_entrega a
        JOIN tickets t ON a.ticket_id = t.id
        WHERE t.user_id = :user_id
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([':user_id' => $userId]);
    $actas = $stmt->fetchAll();
} catch (PDOException $e) {
    $actas = [];
}

$message = '';
$messageType = '';

// Procesar la firma del acta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'firmar_acta') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        $ticketIdFirmar = (int) ($_POST['ticket_id'] ?? 0);
        try {
            // Verificar que el acta pertenezca a un ticket de este usuario
            $stmtCheck = $pdo->prepare("
                SELECT a.id FROM actas_entrega a 
                JOIN tickets t ON a.ticket_id = t.id 
                WHERE a.ticket_id = :tid AND t.user_id = :uid AND a.signed = 0
            ");
            $stmtCheck->execute([':tid' => $ticketIdFirmar, ':uid' => $userId]);
            
            if ($stmtCheck->fetch()) {
                // Actualizar el acta a firmada
                $stmt = $pdo->prepare("UPDATE actas_entrega SET signed = 1, signed_at = NOW() WHERE ticket_id = :tid");
                $stmt->execute([':tid' => $ticketIdFirmar]);

                // Auditoría
                $audit = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:uid, 'firmar_acta', :det, NOW())");
                $audit->execute([':uid' => $userId, ':det' => "Usuario firmó el acta del ticket #$ticketIdFirmar"]);

                $_SESSION['success_message'] = 'Acta firmada exitosamente en señal de conformidad.';
                header('Location: my_actas.php');
                exit;
            } else {
                $message = 'No se encontró el acta o ya fue firmada.';
                $messageType = 'warning';
            }
        } catch (PDOException $e) {
            $message = 'Error al firmar: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-file-signature mr-2 text-primary"></i> Mis Actas de Entrega
        </h1>
        <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Actas Pendientes y Firmadas</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Asunto</th>
                            <th>Fecha de Emisión</th>
                            <th>Estado del Acta</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($actas)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No tienes actas de entrega generadas aún.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($actas as $acta): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars((string)($acta['numero_ticket'] ?? '#' . $acta['ticket_id'])); ?></strong></td>
                                <td><?php echo htmlspecialchars($acta['subject']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($acta['acta_fecha'])); ?></td>
                                <td>
                                    <?php if ($acta['signed'] == 1): ?>
                                        <span class="badge badge-success">Firmada</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Pendiente por Firmar</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <!-- Botón para solo Ver -->
                                    <a href="view_acta.php?id=<?php echo $acta['ticket_id']; ?>" class="btn btn-sm btn-primary mb-1">
                                        <i class="fas fa-eye"></i> Ver Acta
                                    </a>

                                    <!-- Botón para Firmar (Solo si no está firmada) -->
                                    <?php if ($acta['signed'] == 0): ?>
                                        <form method="POST" action="" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="action" value="firmar_acta">
                                            <input type="hidden" name="ticket_id" value="<?php echo $acta['ticket_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success mb-1" onclick="return confirm('¿Estás seguro de firmar el acta en señal de conformidad?');">
                                                <i class="fas fa-signature"></i> Firmar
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