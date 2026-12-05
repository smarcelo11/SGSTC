<?php
// security_audit.php - Auditoría de seguridad del sistema (CON PAGINACIÓN)
declare(strict_types=1);

// ============================================
// 1. PRIMERO: Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/llave.php';
//require_once __DIR__ . '/token.php';
require_once __DIR__ . '/config.php';

//// ============================================
//// 2. VERIFICAR PERMISOS (solo administradores/directores)
//// ============================================
//if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'director') {
//    header('Location: index.php?error=No tienes permiso para ver la auditoría de seguridad');
//    exit;
//}

// ============================================
// 3. CONEXIÓN A LA BASE DE DATOS
// ============================================
require_once __DIR__ . '/db.php';

// ============================================
// 4. OBTENER PARÁMETROS DE FILTRADO Y PÁGINA
// ============================================
$eventFilter = $_GET['event_type'] ?? '';
$ipFilter = $_GET['ip'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
$perPage = (int) ($_GET['per_page'] ?? 10);

// Validar que la página sea al menos 1
if ($page < 1) $page = 1;

// Validar registros por página
$validPerPage = [10, 20, 50, 100, 200];
if (!in_array($perPage, $validPerPage)) {
    $perPage = 10;
}

$offset = ($page - 1) * $perPage;

// ============================================
// 5. OBTENER LISTA DE LOGS DE SEGURIDAD (CON PAGINACIÓN)
// ============================================
try {
    // Construir consulta con filtros
    $sql = "
        SELECT 
            id,
            ip,
            event_type,
            details,
            created_at
        FROM security_logs
        WHERE 1=1
    ";
    
    $countSql = "
        SELECT COUNT(*) as total
        FROM security_logs
        WHERE 1=1
    ";
    
    $params = [];
    $countParams = [];
    
    if (!empty($eventFilter)) {
        $sql .= " AND event_type = :event_type";
        $countSql .= " AND event_type = :event_type";
        $params[':event_type'] = $eventFilter;
        $countParams[':event_type'] = $eventFilter;
    }
    
    if (!empty($ipFilter)) {
        $sql .= " AND ip LIKE :ip";
        $countSql .= " AND ip LIKE :ip";
        $params[':ip'] = "%$ipFilter%";
        $countParams[':ip'] = "%$ipFilter%";
    }
    
    if (!empty($dateFrom)) {
        $sql .= " AND created_at >= :date_from";
        $countSql .= " AND created_at >= :date_from";
        $params[':date_from'] = $dateFrom . ' 00:00:00';
        $countParams[':date_from'] = $dateFrom . ' 00:00:00';
    }
    
    if (!empty($dateTo)) {
        $sql .= " AND created_at <= :date_to";
        $countSql .= " AND created_at <= :date_to";
        $params[':date_to'] = $dateTo . ' 23:59:59';
        $countParams[':date_to'] = $dateTo . ' 23:59:59';
    }
    
    // ============================================
    // 5a. CONTAR TOTAL DE REGISTROS
    // ============================================
    $stmtCount = $pdo->prepare($countSql);
    foreach ($countParams as $key => $value) {
        $stmtCount->bindValue($key, $value);
    }
    $stmtCount->execute();
    $totalRecords = (int) $stmtCount->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);
    
    // ============================================
    // 5b. OBTENER REGISTROS CON PAGINACIÓN
    // ============================================
    $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $params[':limit'] = $perPage;
    $params[':offset'] = $offset;
    
    $stmt = $pdo->prepare($sql);
    
    // Bind de parámetros
    foreach ($params as $key => $value) {
        if ($key === ':limit' || $key === ':offset') {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value);
        }
    }
    
    $stmt->execute();
    $logs = $stmt->fetchAll();
    
    // Obtener tipos de eventos únicos para el filtro
    $stmtEvents = $pdo->query("
        SELECT DISTINCT event_type 
        FROM security_logs 
        ORDER BY event_type
    ");
    $events = $stmtEvents->fetchAll(PDO::FETCH_COLUMN);
    
    // Obtener estadísticas
    $stmtStats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COUNT(DISTINCT ip) as total_ips,
            COUNT(DISTINCT event_type) as total_events,
            MIN(created_at) as first_log,
            MAX(created_at) as last_log
        FROM security_logs
    ");
    $stats = $stmtStats->fetch();

} catch (PDOException $e) {
    http_response_code(500);
    die('Error al obtener los logs de seguridad: ' . $e->getMessage());
}

// ============================================
// 6. INCLUIR VISTAS
// ============================================
require_once __DIR__ . '/vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-shield-alt mr-2 text-danger"></i> Auditoría de Seguridad
        </h1>
        <div>
            <a href="index.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver al Dashboard
            </a>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- ESTADÍSTICAS                              -->
    <!-- ========================================== -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                <i class="fas fa-list mr-1"></i> Total de Eventos
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['total'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shield-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                <i class="fas fa-network-wired mr-1"></i> IPs Únicas
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['total_ips'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-network-wired fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                <i class="fas fa-tags mr-1"></i> Tipos de Eventos
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo number_format($stats['total_events'] ?? 0); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tags fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                <i class="fas fa-clock mr-1"></i> Último Evento
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['last_log'] ? date('d/m/Y H:i:s', strtotime($stats['last_log'])) : 'N/A'; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- FILTROS                                   -->
    <!-- ========================================== -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-filter mr-2"></i> Filtros de Seguridad
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row">
                <div class="col-md-3 mb-2">
                    <label for="event_type" class="small font-weight-bold">Tipo de Evento</label>
                    <select class="form-control form-control-sm" id="event_type" name="event_type">
                        <option value="">Todos los eventos</option>
                        <?php foreach ($events as $event): ?>
                            <option value="<?php echo htmlspecialchars($event); ?>" <?php echo $eventFilter === $event ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(str_replace('_', ' ', $event)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label for="ip" class="small font-weight-bold">IP</label>
                    <input type="text" class="form-control form-control-sm" id="ip" name="ip" placeholder="Ej: 192.168.1.1" value="<?php echo htmlspecialchars($ipFilter); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label for="date_from" class="small font-weight-bold">Desde</label>
                    <input type="date" class="form-control form-control-sm" id="date_from" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label for="date_to" class="small font-weight-bold">Hasta</label>
                    <input type="date" class="form-control form-control-sm" id="date_to" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label for="per_page" class="small font-weight-bold">Mostrar</label>
                    <select class="form-control form-control-sm" id="per_page" name="per_page">
                        <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                        <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                        <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                        <option value="200" <?php echo $perPage === 200 ? 'selected' : ''; ?>>200</option>
                    </select>
                </div>
                <div class="col-md-12 mt-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search mr-1"></i> Filtrar
                    </button>
                    <a href="audit_log.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-undo mr-1"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- LISTA DE LOGS DE SEGURIDAD                -->
    <!-- ========================================== -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list-ul mr-2"></i> Registros de Seguridad
                <span class="badge badge-danger ml-2"><?php echo number_format($totalRecords); ?></span>
            </h6>
        </div>
        <div class="card-body">
            <?php if (empty($logs)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-shield-alt fa-3x mb-3 d-block text-gray-300"></i>
                    <p>No hay registros de seguridad que coincidan con los filtros.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="securityTable" width="100%">
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th style="width: 160px;">Fecha/Hora</th>
                                <th style="width: 140px;">IP</th>
                                <th style="width: 180px;">Evento</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td>#<?php echo $log['id']; ?></td>
                                    <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                    <td>
                                        <code class="text-primary"><?php echo htmlspecialchars($log['ip']); ?></code>
                                    </td>
                                    <td>
                                        <?php
                                        $badgeColors = [
                                            'successful_login' => 'badge-success',
                                            'failed_login' => 'badge-danger',
                                            'rate_limit' => 'badge-warning',
                                            'blocked_ip' => 'badge-dark',
                                            'recover_password_attempt' => 'badge-info',
                                        ];
                                        
                                        $color = 'badge-secondary';
                                        foreach ($badgeColors as $key => $value) {
                                            if (strpos($log['event_type'], $key) !== false) {
                                                $color = $value;
                                                break;
                                            }
                                        }
                                        ?>
                                        <span class="badge <?php echo $color; ?>">
                                            <?php echo htmlspecialchars(str_replace('_', ' ', $log['event_type'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        if (!empty($log['details'])) {
                                            $details = json_decode($log['details'], true);
                                            if ($details) {
                                                echo '<pre style="font-size: 0.7rem; margin: 0; white-space: pre-wrap; word-break: break-all; max-height: 100px; overflow-y: auto;">';
                                                echo htmlspecialchars(json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                                                echo '</pre>';
                                            } else {
                                                echo htmlspecialchars($log['details']);
                                            }
                                        } else {
                                            echo '<span class="text-muted">Sin detalles</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- ========================================== -->
                <!-- PAGINACIÓN                               -->
                <!-- ========================================== -->
                <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div>
                        <span class="text-muted small">
                            Mostrando <?php echo $offset + 1; ?> - <?php echo min($offset + $perPage, $totalRecords); ?> de <?php echo number_format($totalRecords); ?> registros
                        </span>
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <!-- Primera página -->
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1, 'per_page' => $perPage])); ?>">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Anterior -->
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1, 'per_page' => $perPage])); ?>">
                                        <i class="fas fa-angle-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Páginas -->
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            // Mostrar siempre primera página si estamos lejos
                            if ($startPage > 1) {
                                echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => 1, 'per_page' => $perPage])) . '">1</a></li>';
                                if ($startPage > 2) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                            }
                            
                            for ($i = $startPage; $i <= $endPage; $i++):
                            ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i, 'per_page' => $perPage])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php
                            // Mostrar siempre última página si estamos lejos
                            if ($endPage < $totalPages) {
                                if ($endPage < $totalPages - 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $totalPages, 'per_page' => $perPage])) . '">' . $totalPages . '</a></li>';
                            }
                            ?>
                            
                            <!-- Siguiente -->
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1, 'per_page' => $perPage])); ?>">
                                        <i class="fas fa-angle-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Última página -->
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $totalPages, 'per_page' => $perPage])); ?>">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
                
            <?php endif; ?>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- ACCIONES ADICIONALES                     -->
    <!-- ========================================== -->
    <div class="card shadow mb-4 border-left-warning">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-warning">
                <i class="fas fa-tools mr-2"></i> Acciones
            </h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <a href="audit_log.php?per_page=100" class="btn btn-info btn-block">
                        <i class="fas fa-list mr-2"></i> Mostrar más registros
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="export_security.php?<?php echo http_build_query([
                        'event_type' => $eventFilter,
                        'ip' => $ipFilter,
                        'date_from' => $dateFrom,
                        'date_to' => $dateTo
                    ]); ?>" 
                    class="btn btn-success btn-block" 
                    onclick="return confirm('¿Exportar los registros filtrados?');">
                        <i class="fas fa-file-export mr-2"></i> Exportar a CSV
                    </a>
                </div>
                <div class="col-md-4">
                    <form method="POST" action="" onsubmit="return confirm('¿Eliminar todos los registros de seguridad antiguos? Esta acción no se puede deshacer.');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="clean_old_security_logs">
                        <button type="submit" class="btn btn-danger btn-block">
                            <i class="fas fa-trash mr-2"></i> Limpiar registros antiguos
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/vistas/parte_inferior.php';
require_once __DIR__ . '/session_watch.php';
?>