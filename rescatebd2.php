<?php
// fix_defaults.php - Corregir valores DEFAULT en las tablas
declare(strict_types=1);

$dsn = 'pgsql:host=localhost;port=5433;dbname=secure_system';
$dbUser = 'postgres';
$dbPass = 'ocarina1234';

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    echo "<!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='utf-8'>
        <title>Corregir DEFAULT en tablas</title>
        <link href='css/sb-admin-2.min.css' rel='stylesheet'>
        <style>
            body { padding: 30px; background: #f8f9fc; }
            .container { max-width: 800px; margin: 0 auto; }
            .card { border-radius: 10px; }
            .success { color: #1cc88a; }
            .error { color: #e74a3b; }
            .info { color: #4e73df; }
        </style>
    </head>
    <body>
    <div class='container'>";

    echo "<div class='card shadow mb-4'>
        <div class='card-header py-3'>
            <h6 class='m-0 font-weight-bold text-primary'>
                <i class='fas fa-tools mr-2'></i> Corrigiendo valores DEFAULT
            </h6>
        </div>
        <div class='card-body'>";

    // ============================================
    // LISTA DE ALTER TABLE A EJECUTAR
    // ============================================
    $alterStatements = [
        // USERS
        'users.created_at' => "ALTER TABLE users ALTER COLUMN created_at SET DEFAULT NOW()",
        'users.updated_at' => "ALTER TABLE users ALTER COLUMN updated_at SET DEFAULT NOW()",
        
        // TICKETS
        'tickets.created_at' => "ALTER TABLE tickets ALTER COLUMN created_at SET DEFAULT NOW()",
        'tickets.updated_at' => "ALTER TABLE tickets ALTER COLUMN updated_at SET DEFAULT NOW()",
        
        // DIAGNOSTICOS
        'diagnosticos.created_at' => "ALTER TABLE diagnosticos ALTER COLUMN created_at SET DEFAULT NOW()",
        
        // PRUEBAS_FUNCIONAMIENTO
        'pruebas_funcionamiento.created_at' => "ALTER TABLE pruebas_funcionamiento ALTER COLUMN created_at SET DEFAULT NOW()",
        
        // ACTAS_ENTREGA
        'actas_entrega.created_at' => "ALTER TABLE actas_entrega ALTER COLUMN created_at SET DEFAULT NOW()",
        
        // AUDIT_LOG
        'audit_log.created_at' => "ALTER TABLE audit_log ALTER COLUMN created_at SET DEFAULT NOW()",
        
        // SECURITY_QUESTIONS
        'security_questions.created_at' => "ALTER TABLE security_questions ALTER COLUMN created_at SET DEFAULT NOW()",
        'security_questions.updated_at' => "ALTER TABLE security_questions ALTER COLUMN updated_at SET DEFAULT NOW()",
        
        // IP_BLACKLIST
        'ip_blacklist.created_at' => "ALTER TABLE ip_blacklist ALTER COLUMN created_at SET DEFAULT NOW()",
        
        // RATE_LIMIT
        'rate_limit.request_time' => "ALTER TABLE rate_limit ALTER COLUMN request_time SET DEFAULT NOW()",
        
        // SECURITY_LOGS
        'security_logs.created_at' => "ALTER TABLE security_logs ALTER COLUMN created_at SET DEFAULT NOW()",
    ];

    $success = 0;
    $errors = 0;

    // ============================================
    // EJECUTAR CADA ALTER TABLE
    // ============================================
    foreach ($alterStatements as $key => $sql) {
        try {
            $pdo->exec($sql);
            echo "<div class='alert alert-success'>";
            echo "<i class='fas fa-check-circle mr-2'></i>";
            echo "✅ <strong>" . htmlspecialchars($key) . "</strong> - DEFAULT aplicado";
            echo "</div>";
            $success++;
        } catch (PDOException $e) {
            echo "<div class='alert alert-danger'>";
            echo "<i class='fas fa-times-circle mr-2'></i>";
            echo "❌ <strong>" . htmlspecialchars($key) . "</strong> - " . htmlspecialchars($e->getMessage());
            echo "</div>";
            $errors++;
        }
    }

    // ============================================
    // VERIFICAR RESULTADOS
    // ============================================
    echo "<hr>";
    echo "<h5><i class='fas fa-search mr-2'></i> Verificación:</h5>";
    
    $stmt = $pdo->query("
        SELECT 
            table_name,
            column_name,
            column_default
        FROM information_schema.columns
        WHERE column_default LIKE 'now()%'
        ORDER BY table_name, column_name
    ");
    $columns = $stmt->fetchAll();

    echo "<div class='table-responsive'>";
    echo "<table class='table table-bordered table-hover'>";
    echo "<thead class='thead-light'>
        <tr>
            <th>Tabla</th>
            <th>Columna</th>
            <th>Default</th>
        </tr>
    </thead>
    <tbody>";
    
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['table_name']) . "</td>";
        echo "<td>" . htmlspecialchars($col['column_name']) . "</td>";
        echo "<td><span class='badge badge-success'>" . htmlspecialchars($col['column_default']) . "</span></td>";
        echo "</tr>";
    }
    
    echo "</tbody></table></div>";

    // ============================================
    // RESUMEN
    // ============================================
    echo "<hr>";
    echo "<div class='alert alert-info'>";
    echo "<i class='fas fa-chart-bar mr-2'></i>";
    echo "<strong>Resumen:</strong> ";
    echo "✅ Exitosos: <strong>$success</strong> | ";
    echo "❌ Errores: <strong>$errors</strong>";
    echo "</div>";

    // ============================================
    // BOTONES
    // ============================================
    echo "<div class='text-center mt-3'>";
    echo "<a href='login.php' class='btn btn-primary btn-lg'>";
    echo "<i class='fas fa-sign-in-alt mr-2'></i> Ir al Login";
    echo "</a>";
    echo " ";
    echo "<a href='index.php' class='btn btn-success btn-lg'>";
    echo "<i class='fas fa-home mr-2'></i> Ir al Dashboard";
    echo "</a>";
    echo "</div>";

    echo "</div></div></div></body></html>";

} catch (PDOException $e) {
    http_response_code(500);
    echo "<div class='alert alert-danger'>❌ Error de conexión: " . $e->getMessage() . "</div>";
}
?>