<?php
// view_ticket.php - Ver detalle de un ticket
declare(strict_types=1);

// ============================================
// 1. PRIMERO: Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/../../llave.php';
//require_once __DIR__ . '/token.php';
require_once __DIR__ . '/../../config.php';

// ============================================
// 2. OBTENER ID DEL TICKET
// ============================================
$ticketId = (int) ($_GET['id'] ?? 0);

if ($ticketId <= 0) {
    header('Location: my_tickets.php?error=ID no válido');
    exit;
}

// ============================================
// 3. CONEXIÓN A LA BASE DE DATOS
// ============================================
require_once __DIR__ . '/../../db.php';

// ============================================
// 4. OBTENER DATOS DEL TICKET
// ============================================
try {
    $stmt = $pdo->prepare("
        SELECT 
            t.*,
            u.full_name as user_name,
            u.username as user_username,
            tec.full_name as technician_name,
            tec.username as technician_username,
            tec.email as technician_email
        FROM tickets t
        LEFT JOIN users u ON t.user_id = u.id
        LEFT JOIN users tec ON t.technician_id = tec.id
        WHERE t.id = :id
    ");
    $stmt->execute([':id' => $ticketId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        header('Location: my_tickets.php?error=Ticket no encontrado');
        exit;
    }

    // Verificar que el usuario tenga permiso para ver este ticket
    $userId = (int) $_SESSION['user_id'];
    $role = $_SESSION['role'] ?? 'empleado';
    
    if ($role === 'empleado' && (int) $ticket['user_id'] !== $userId) {
        header('Location: my_tickets.php?error=No tienes permiso para ver este ticket');
        exit;
    }

} catch (PDOException $e) {
    http_response_code(500);
    die('Error al obtener el ticket: ' . $e->getMessage());
}

// Obtener historial de pruebas
$stmtPruebas = $pdo->prepare("SELECT * FROM pruebas_funcionamiento WHERE ticket_id = :id ORDER BY created_at DESC");
$stmtPruebas->execute([':id' => $ticketId]);
$pruebas = $stmtPruebas->fetchAll();

// ============================================
// 5. INCLUIR VISTAS
// ============================================
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-ticket-alt mr-2 text-primary"></i>
            Ticket #<?php echo $ticket['id']; ?>
        </h1>
        <div>
            <!-- BOTÓN DE EDITAR -->
            <?php 
            // Variables seguras para evitar errores si la sesión falla
            $userRole = $_SESSION['role'] ?? 'empleado'; 
            $userId = $_SESSION['user_id'] ?? 0;
            ?>

            <!-- Botón para USUARIO (Solo si es su ticket y está abierto) -->
            <?php if ($userRole === 'empleado' && $ticket['user_id'] == $userId && $ticket['status'] === 'abierto'): ?>
                <a href="edit_ticket_user.php?id=<?php echo $ticket['id']; ?>" class="d-none d-sm-inline-block btn btn-sm btn-warning shadow-sm mr-2">
                    <i class="fas fa-edit fa-sm text-white-50"></i> Editar Ticket
                </a>
            <?php endif; ?>

            <!-- Botón para TÉCNICO/ADMIN (Siempre que el ticket no esté cerrado) -->
            <?php if (in_array($userRole, ['tecnico', 'admin', 'director']) && $ticket['status'] !== 'cerrado'): ?>
                <a href="edit_ticket_tech.php?id=<?php echo $ticket['id']; ?>" class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm mr-2">
                    <i class="fas fa-tools fa-sm text-white-50"></i> Gestionar Ticket
                </a>
            <?php endif; ?>
            <!-- Botón Volver para TÉCNICOS -->
            <?php if (in_array($userRole, ['tecnico', 'admin', 'director'])): ?>
                <a href="my_assigned_tickets.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
                    <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver a Mis Tickets Asignados
                </a>
            <?php else: ?>
                <!-- Botón Volver para USUARIOS -->
                <a href="my_tickets.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
                    <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver a Mis Tickets
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- INFORMACIÓN DEL TICKET                     -->
    <!-- ========================================== -->
    <div class="row">
        <!-- Columna Izquierda: Detalles completos del Ticket -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle mr-2"></i> Detalles del Ticket
                    </h6>
                </div>
                <div class="card-body">
                    
                    <!-- Número de Ticket y Fechas -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-600">Número de Ticket</label>
                                <p class="form-control-plaintext font-weight-bold text-primary">
                                    <?php echo htmlspecialchars($ticket['numero_ticket'] ?? '#' . $ticket['id']); ?>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-600">Fecha de Creación</label>
                                <p class="form-control-plaintext">
                                    <?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-600">Última Actualización</label>
                                <p class="form-control-plaintext">
                                    <?php echo date('d/m/Y H:i', strtotime($ticket['updated_at'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Creador y Técnico -->
                    <div class="row mb-4">
                        <!-- Creado por -->
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-600">Creado por</label>
                                <p class="form-control-plaintext">
                                    <i class="fas fa-user text-primary mr-1"></i>
                                    <?php echo htmlspecialchars($ticket['user_username'] ?? 'N/A'); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Prioridad -->
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-600">Prioridad</label>
                                <div class="form-control-plaintext">
                                    <?php
                                    $badgeClass = ['baja' => 'badge-success', 'media' => 'badge-warning', 'alta' => 'badge-danger', 'critica' => 'badge-dark'];
                                    ?>
                                    <span class="badge <?php echo $badgeClass[$ticket['priority']] ?? 'badge-secondary'; ?>">
                                        <?php echo ucfirst($ticket['priority']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Estado Actual -->
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-600">Estado Actual</label>
                                <div class="form-control-plaintext">
                                    <?php
                                    $statusBadge = ['abierto' => 'badge-primary', 'en_diagnostico' => 'badge-info', 'en_pruebas' => 'badge-warning', 'listo_para_entrega' => 'badge-success', 'cerrado' => 'badge-secondary'];
                                    ?>
                                    <span class="badge <?php echo $statusBadge[$ticket['status']] ?? 'badge-secondary'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Asunto -->
                    <div class="form-group row mb-3">
                        <label class="col-sm-2 col-form-label font-weight-bold text-gray-600">Asunto</label>
                        <div class="col-sm-10">
                            <div class="form-control-plaintext border rounded p-3 bg-light font-weight-bold text-gray-800">
                                <?php echo htmlspecialchars($ticket['subject']); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Descripción -->
                    <div class="form-group row mb-0">
                        <label class="col-sm-2 col-form-label font-weight-bold text-gray-600">Descripción</label>
                        <div class="col-sm-10">
                            <div class="form-control-plaintext border rounded p-3 bg-light">
                                <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: (La dejo igual por ahora) -->
        <div class="col-lg-4">
            
            <!-- Información del técnico -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-user-tie mr-2"></i> Técnico Asignado
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($ticket['technician_id'])): ?>
                        <p class="mb-1"><strong><i class="fas fa-user text-primary"></i> Nombre:</strong><br>
                            <?php echo htmlspecialchars($ticket['technician_name'] ?? 'No registrado'); ?>
                        </p>
                        <p class="mb-0"><strong><i class="fas fa-envelope text-info"></i> Correo:</strong><br>
                            <?php echo htmlspecialchars($ticket['technician_email'] ?? 'No registrado'); ?>
                        </p>
                        <!-- Fecha en que tomó el ticket -->
                        <p class="mb-0 mt-2"><strong><i class="fas fa-calendar-alt text-warning"></i> Tomó el ticket el:</strong><br>
                            <?php echo date('d/m/Y H:i', strtotime($ticket['updated_at'])); ?>
                        </p>
                    <?php else: ?>
                        <p class="text-muted mb-0">El ticket aún no tiene un técnico asignado.</p>
                    <?php endif; ?>
                </div>
            </div>
                <?php if (!empty($pruebas)): ?>
                <div class="card shadow mb-4 border-left-warning">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-warning">
                            <i class="fas fa-flask mr-2"></i> Última Prueba
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php 
                        // Tomamos solo la primera prueba (la más reciente)
                        $ultimaPrueba = $pruebas[0]; 
                        ?>
                        
                        <p class="mb-2">
                            <strong>Resultado:</strong> 
                            <?php if ($ultimaPrueba['passed'] == 1): ?>
                                <span class="badge badge-success">Exitoso</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Fallido</span>
                            <?php endif; ?>
                        </p>
                        
                        <p class="small text-muted mb-2">
                            <i class="far fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($ultimaPrueba['created_at'])); ?>
                        </p>
                        
                        <div class="border rounded p-2 bg-light" style="max-height: 100px; overflow-y: auto;">
                            <p class="small mb-0"><?php echo nl2br(htmlspecialchars($ultimaPrueba['result'])); ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php 
require_once __DIR__ . '/../../vistas/parte_inferior.php';
require_once __DIR__ . '/../../session_watch.php';
?>