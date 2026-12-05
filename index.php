<?php
require_once 'llave.php';   // Configuración de sesión
//require_once 'token.php';   // Tokens CSRF
require_once 'session_watch.php';
require_once 'vistas/parte_superior.php';

// ============================================
// CONSULTAS PARA ESTADÍSTICAS
// ============================================
require_once 'db.php';

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Si hay error, mostrar 0 en las estadísticas
    $totalTickets = 0;
    $ticketsAbiertos = 0;
    $ticketsCerrados = 0;
    $totalUsuarios = 0;
    $totalTecnicos = 0;
    $logsRecientes = [];
}

// ============================================
// 1. ESTADÍSTICAS DE TICKETS
// ============================================
try {
    // Total de tickets
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets");
    $totalTickets = $stmt->fetchColumn() ?: 0;
    
    // Tickets abiertos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets WHERE status = 'abierto'");
    $ticketsAbiertos = $stmt->fetchColumn() ?: 0;
    
    // Tickets cerrados
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets WHERE status = 'cerrado'");
    $ticketsCerrados = $stmt->fetchColumn() ?: 0;
    
} catch (PDOException $e) {
    $totalTickets = 0;
    $ticketsAbiertos = 0;
    $ticketsCerrados = 0;
}

// ============================================
// 2. ESTADÍSTICAS DE USUARIOS
// ============================================
try {
    // Total de usuarios
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $totalUsuarios = $stmt->fetchColumn() ?: 0;
    
    // Total de técnicos (rol = 'tecnico' o 'admin')
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role IN ('tecnico', 'admin', 'director')");
    $totalTecnicos = $stmt->fetchColumn() ?: 0;
    
} catch (PDOException $e) {
    $totalUsuarios = 0;
    $totalTecnicos = 0;
}

// ============================================
// 3. LOGS RECIENTES (últimos 5)
// ============================================
$logsRecientes = [];
try {
    $stmt = $pdo->query("
        SELECT 
            al.id,
            al.action,
            al.details,
            al.created_at,
            u.username
        FROM audit_log al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 5
    ");
    $logsRecientes = $stmt->fetchAll();
} catch (PDOException $e) {
    $logsRecientes = [];
}

?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-home mr-2 text-primary"></i>
            Bienvenido, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Usuario'); ?>
        </h1>
    </div>

    <!-- ========================================== -->
    <!-- FILA 1: ESTADÍSTICAS PRINCIPALES           -->
    <!-- ========================================== -->
    <div class="row">
        <!-- Card: Total Tickets -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                <i class="fas fa-ticket-alt mr-1"></i> Total Tickets
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($totalTickets); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-ticket-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Tickets Abiertos -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                <i class="fas fa-clock mr-1"></i> Tickets Abiertos
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($ticketsAbiertos); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Tickets Cerrados -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                <i class="fas fa-check-circle mr-1"></i> Tickets Cerrados
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($ticketsCerrados); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Usuarios -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                <i class="fas fa-users mr-1"></i> Usuarios
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($totalUsuarios); ?>
                            </div>
                            <div class="small text-muted">
                                <i class="fas fa-user-cog mr-1"></i>
                                Técnicos: <?php echo number_format($totalTecnicos); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- FILA 2: MÓDULOS PRINCIPALES               -->
    <!-- ========================================== -->
    <div class="row">
        <!-- Card: Registro de Ticket -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                        <i class="fas fa-user mr-1"></i> Usuarios
                    </div>
                    <div class="h5 mb-3 font-weight-bold text-gray-800">
                        Registro de Ticket
                    </div>
                    <div class="mb-3 text-gray-600 small">
                        <i class="fas fa-ticket-alt mr-1 text-primary"></i>
                        Total: <?php echo number_format($totalTickets); ?>
                        <br>
                        <i class="fas fa-clock mr-1 text-warning"></i>
                        Abiertos: <?php echo number_format($ticketsAbiertos); ?>
                    </div>
                    <a href="views/tickets/create_ticket.php" class="btn btn-primary btn-user btn-block">
                        <i class="fas fa-plus-circle mr-2"></i> Registrar
                    </a>
                    <a href="views/tickets/my_tickets.php" class="btn btn-primary btn-user btn-block">
                        <i class="fas fa-history mr-2"></i> Historial
                    </a>
                </div>
            </div>
        </div>

        <!-- Card: Diagnóstico -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                        <i class="fas fa-user-tie mr-1"></i> Técnicos
                    </div>
                    <div class="h5 mb-3 font-weight-bold text-gray-800">
                        Diagnóstico
                    </div>
                    <div class="mb-3 text-gray-600 small">
                        <i class="fas fa-stethoscope mr-1 text-success"></i>
                        Pendientes: <?php echo number_format($ticketsAbiertos); ?>
                        <br>
                        <i class="fas fa-users mr-1 text-info"></i>
                        Técnicos: <?php echo number_format($totalTecnicos); ?>
                    </div>
                    <a href="#" class="btn btn-success btn-user btn-block">
                        <i class="fas fa-tools mr-2"></i> Diagnosticar
                    </a>
                    <a href="#" class="btn btn-success btn-user btn-block">
                        <i class="fas fa-flask mr-2"></i> Pruebas
                    </a>
                </div>
            </div>
        </div>

        <!-- Card: Acta Digital -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                        <i class="fas fa-file-signature mr-1"></i> Usuario Final
                    </div>
                    <div class="h5 mb-3 font-weight-bold text-gray-800">
                        Acta Digital
                    </div>
                    <div class="mb-3 text-gray-600 small">
                        <i class="fas fa-file-signature mr-1 text-info"></i>
                        Generadas: 0
                    </div>
                    <a href="#" class="btn btn-info btn-user btn-block">
                        <i class="fas fa-file-signature mr-2"></i> Ver Actas
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- FILA 3: LOGS RECIENTES                    -->
    <!-- ========================================== -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list-ul mr-2"></i> Actividad reciente
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($logsRecientes)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            No hay actividad reciente
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Acción</th>
                                        <th>Detalle</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logsRecientes as $log): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($log['username'])): ?>
                                                    <i class="fas fa-user text-primary mr-1"></i>
                                                    <?php echo htmlspecialchars($log['username']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Sistema</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary badge-sm">
                                                    <?php echo htmlspecialchars(str_replace('_', ' ', $log['action'] ?? 'Acción')); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($log['details'] ?? ''); ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php 
                                                    $fecha = new DateTime($log['created_at']);
                                                    echo $fecha->format('d/m/Y H:i');
                                                    ?>
                                                </small>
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

    <!-- ========================================== -->
    <!-- FILA 4: INFORMACIÓN DEL SISTEMA           -->
    <!-- ========================================== -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle mr-2"></i> Información del sistema
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-2 text-gray-700">
                                <i class="fas fa-server text-primary mr-2"></i>
                                <strong>Sistema:</strong> SGSTC v2.0
                            </div>
                            <div class="mb-2 text-gray-700">
                                <i class="fas fa-user text-success mr-2"></i>
                                <strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? 'Invitado'); ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-2 text-gray-700">
                                <i class="fas fa-tag text-warning mr-2"></i>
                                <strong>Rol:</strong> <?php echo htmlspecialchars(ucfirst($_SESSION['role'] ?? 'Sin rol')); ?>
                            </div>
                            <div class="mb-2 text-gray-700">
                                <i class="fas fa-calendar text-info mr-2"></i>
                                <strong>Fecha:</strong> <?php echo date('d/m/Y H:i'); ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-2 text-gray-700">
                                <i class="fas fa-ticket-alt text-primary mr-2"></i>
                                <strong>Tickets:</strong> <?php echo number_format($totalTickets); ?>
                            </div>
                            <div class="mb-2 text-gray-700">
                                <i class="fas fa-users text-success mr-2"></i>
                                <strong>Usuarios:</strong> <?php echo number_format($totalUsuarios); ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info mb-0 mt-3">
                        <i class="fas fa-shield-alt mr-2"></i>
                        Sistema operativo y en funcionamiento. Conexión segura.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once 'vistas/parte_inferior.php';
?>