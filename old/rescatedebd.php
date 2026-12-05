<?php
// fix_default_values.php - Agregar valores por defecto a todas las tablas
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
    <html>
    <head><title>Reparar valores por defecto</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: #4e73df; }
    </style>
    </head>
    <body>
    <div class='container'>
    <h2>🔧 Agregando valores por defecto a las tablas</h2>";

    $fixes = [
        'security_logs' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE security_logs ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'rate_limit' => [
            'column' => 'request_time',
            'sql' => "ALTER TABLE rate_limit ALTER COLUMN request_time SET DEFAULT NOW()"
        ],
        'audit_log' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE audit_log ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'diagnosticos' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE diagnosticos ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'pruebas_funcionamiento' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE pruebas_funcionamiento ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'actas_entrega' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE actas_entrega ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'tickets' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE tickets ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'tickets' => [
            'column' => 'updated_at',
            'sql' => "ALTER TABLE tickets ALTER COLUMN updated_at SET DEFAULT NOW()"
        ],
        'users' => [
            'column' => 'created_at',
            'sql' => "ALTER TABLE users ALTER COLUMN created_at SET DEFAULT NOW()"
        ],
        'users' => [
            'column' => 'updated_at',
            'sql' => "ALTER TABLE users ALTER COLUMN updated_at SET DEFAULT NOW()"
        ]
    ];

    foreach ($fixes as $table => $fix) {
        try {
            $pdo->exec($fix['sql']);
            echo "<div class='success'>✅ Tabla '$table': columna '{$fix['column']}' ahora tiene valor por defecto</div>";
        } catch (PDOException $e) {
            // Si la columna ya tiene valor por defecto, mostrar mensaje
            if (strpos($e->getMessage(), 'already exists') !== false) {
                echo "<div class='info'>ℹ️ Tabla '$table': columna '{$fix['column']}' ya tiene valor por defecto</div>";
            } else {
                echo "<div class='error'>❌ Error en '$table': " . $e->getMessage() . "</div>";
            }
        }
    }

    // ============================================
    // VERIFICAR LA ESTRUCTURA ACTUAL
    // ============================================
    echo "<hr><h3>📊 Verificando estructura actual</h3>";

    $stmt = $pdo->query("
        SELECT 
            table_name,
            column_name,
            column_default
        FROM information_schema.columns
        WHERE table_name IN ('security_logs', 'rate_limit', 'audit_log', 'tickets', 'users')
        AND column_name IN ('created_at', 'updated_at', 'request_time')
        ORDER BY table_name, column_name
    ");
    $columns = $stmt->fetchAll();

    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>
        <tr style='background: #f0f0f0;'>
            <th>Tabla</th>
            <th>Columna</th>
            <th>Valor por defecto</th>
        </tr>";

    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['table_name']) . "</td>";
        echo "<td>" . htmlspecialchars($col['column_name']) . "</td>";
        echo "<td>" . ($col['column_default'] ?: '<span style="color: red;">❌ Sin valor por defecto</span>') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<hr>";
    echo "<div class='success'><strong>✅ Reparación completada.</strong></div>";
    echo "<br><a href='login.php' style='background: #4e73df; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir al Login</a>";
    echo "</div></body></html>";

} catch (PDOException $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}
?>