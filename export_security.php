<?php
// export_security.php - Exportar logs de seguridad a CSV (respetando filtros)
declare(strict_types=1);

require_once __DIR__ . '/llave.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

//// ============================================
//// 1. VERIFICAR PERMISOS
//// ============================================
//if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'director') {
//    header('Location: index.php?error=No tienes permiso');
//    exit;
//}

// ============================================
// 2. OBTENER FILTROS DE LA URL
// ============================================
$eventFilter = $_GET['event_type'] ?? '';
$ipFilter = $_GET['ip'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

try {
    // ============================================
    // 3. CONSTRUIR CONSULTA CON FILTROS
    // ============================================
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
    
    $params = [];
    
    if (!empty($eventFilter)) {
        $sql .= " AND event_type = :event_type";
        $params[':event_type'] = $eventFilter;
    }
    
    if (!empty($ipFilter)) {
        $sql .= " AND ip LIKE :ip";
        $params[':ip'] = "%$ipFilter%";
    }
    
    if (!empty($dateFrom)) {
        $sql .= " AND created_at >= :date_from";
        $params[':date_from'] = $dateFrom . ' 00:00:00';
    }
    
    if (!empty($dateTo)) {
        $sql .= " AND created_at <= :date_to";
        $params[':date_to'] = $dateTo . ' 23:59:59';
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $logs = $stmt->fetchAll();

    // ============================================
    // 4. GENERAR CSV
    // ============================================
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="seguridad_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Escribir BOM para UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Escribir encabezados
    fputcsv($output, ['ID', 'Fecha', 'IP', 'Evento', 'Detalles']);
    
    // Escribir datos
    foreach ($logs as $log) {
        $details = '';
        if (!empty($log['details'])) {
            $decoded = json_decode($log['details'], true);
            $details = $decoded ? json_encode($decoded) : $log['details'];
        }
        
        fputcsv($output, [
            $log['id'],
            date('d/m/Y H:i:s', strtotime($log['created_at'])),
            $log['ip'],
            str_replace('_', ' ', $log['event_type']),
            $details
        ]);
    }
    
    fclose($output);
    exit;

} catch (PDOException $e) {
    die('Error al exportar: ' . $e->getMessage());
}
?>