<?php
// check_database.php - Auditoría de la base de datos para backup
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
} catch (PDOException $e) {
    die('Error de conexión: ' . $e->getMessage());
}

// ============================================
// FUNCIONES AUXILIARES
// ============================================
function badge($ok, $text = '') {
    if ($ok === true) return "<span class='badge badge-success'>✅ OK</span>";
    if ($ok === false) return "<span class='badge badge-danger'>❌ FALTA</span>";
    return "<span class='badge badge-warning'>⚠️ $text</span>";
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Auditoría de Base de Datos</title>
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <style>
        body { padding: 30px; background: #f8f9fc; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { border-radius: 10px; margin-bottom: 20px; }
        .section-title { 
            background: #4e73df; 
            color: white; 
            padding: 10px 15px; 
            border-radius: 5px; 
            margin: 20px 0 15px 0;
            font-weight: bold;
        }
        .table-sm td, .table-sm th { padding: 5px; font-size: 0.85rem; }
        pre { background: #f8f9fc; padding: 10px; border-radius: 5px; font-size: 0.8rem; }
    </style>
</head>
<body>
<div class="container">

    <h1 class="h3 mb-4 text-gray-800">
        <i class="fas fa-database mr-2"></i> Auditoría de Base de Datos
    </h1>

    <?php
    // ============================================
    // 1. LISTA DE TABLAS
    // ============================================
    echo "<div class='section-title'>📋 1. TABLAS EXISTENTES</div>";
    
    $stmt = $pdo->query("
        SELECT tablename 
        FROM pg_tables 
        WHERE schemaname = 'public' 
        ORDER BY tablename
    ");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<div class='card'><div class='card-body'>";
    echo "<p>Total de tablas: <strong>" . count($tables) . "</strong></p>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<tr><th>Tabla</th><th>¿Tiene id?</th><th>¿Tiene PK?</th><th>¿Tiene SERIAL?</th></tr>";
    
    foreach ($tables as $table) {
        // ¿Tiene columna id?
        $stmt = $pdo->prepare("
            SELECT EXISTS (
                SELECT 1 FROM information_schema.columns 
                WHERE table_name = :table AND column_name = 'id'
            )
        ");
        $stmt->execute([':table' => $table]);
        $hasId = $stmt->fetchColumn();
        
        // ¿Tiene PK?
        $stmt = $pdo->prepare("
            SELECT EXISTS (
                SELECT 1 FROM information_schema.table_constraints 
                WHERE table_name = :table AND constraint_type = 'PRIMARY KEY'
            )
        ");
        $stmt->execute([':table' => $table]);
        $hasPk = $stmt->fetchColumn();
        
        // ¿Tiene SERIAL?
        $hasSerial = false;
        if ($hasId) {
            $stmt = $pdo->prepare("
                SELECT pg_get_serial_sequence(:table, 'id') as seq
            ");
            $stmt->execute([':table' => $table]);
            $hasSerial = $stmt->fetchColumn() !== false;
        }
        
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($table) . "</strong></td>";
        echo "<td>" . badge($hasId) . "</td>";
        echo "<td>" . badge($hasPk) . "</td>";
        echo "<td>" . badge($hasSerial) . "</td>";
        echo "</tr>";
    }
    echo "</table></div></div>";

    // ============================================
    // 2. FOREIGN KEYS (RELACIONES)
    // ============================================
    echo "<div class='section-title'>🔗 2. RELACIONES (FOREIGN KEYS)</div>";
    
    $stmt = $pdo->query("
        SELECT 
            tc.table_name AS tabla_origen,
            kcu.column_name AS columna_origen,
            ccu.table_name AS tabla_destino,
            ccu.column_name AS columna_destino,
            tc.constraint_name AS nombre_constraint
        FROM information_schema.table_constraints tc
        JOIN information_schema.key_column_usage kcu
            ON tc.constraint_name = kcu.constraint_name
        JOIN information_schema.constraint_column_usage ccu
            ON ccu.constraint_name = tc.constraint_name
        WHERE tc.constraint_type = 'FOREIGN KEY'
        ORDER BY tc.table_name, kcu.column_name
    ");
    $fks = $stmt->fetchAll();
    
    echo "<div class='card'><div class='card-body'>";
    if (empty($fks)) {
        echo "<div class='alert alert-danger'>";
        echo "<h5>❌ NO HAY FOREIGN KEYS DEFINIDAS</h5>";
        echo "<p>Por eso el backup no se ordena correctamente.</p>";
        echo "<p><strong>Necesitas agregar las FK manualmente.</strong></p>";
        echo "</div>";
    } else {
        echo "<p>Total de relaciones: <strong>" . count($fks) . "</strong></p>";
        echo "<table class='table table-sm table-bordered'>";
        echo "<tr><th>Tabla Origen</th><th>Columna</th><th>→</th><th>Tabla Destino</th><th>Columna</th></tr>";
        foreach ($fks as $fk) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($fk['tabla_origen']) . "</td>";
            echo "<td>" . htmlspecialchars($fk['columna_origen']) . "</td>";
            echo "<td>→</td>";
            echo "<td>" . htmlspecialchars($fk['tabla_destino']) . "</td>";
            echo "<td>" . htmlspecialchars($fk['columna_destino']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div></div>";

    // ============================================
    // 3. VERIFICAR DEPENDENCIAS ESPERADAS
    // ============================================
    echo "<div class='section-title'>🎯 3. DEPENDENCIAS ESPERADAS</div>";
    
    $expectedFks = [
        'tickets' => ['user_id', 'technician_id'],
        'diagnosticos' => ['ticket_id', 'technician_id'],
        'pruebas_funcionamiento' => ['ticket_id', 'technician_id'],
        'actas_entrega' => ['ticket_id', 'generated_by'],
        'audit_log' => ['user_id'],
        'security_questions' => ['user_id'],
    ];
    
    $existingFks = [];
    foreach ($fks as $fk) {
        $existingFks[$fk['tabla_origen']][] = $fk['columna_origen'];
    }
    
    echo "<div class='card'><div class='card-body'>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<tr><th>Tabla</th><th>Columna FK</th><th>Estado</th></tr>";
    
    $missingFks = [];
    foreach ($expectedFks as $table => $columns) {
        foreach ($columns as $column) {
            $exists = isset($existingFks[$table]) && in_array($column, $existingFks[$table]);
            echo "<tr>";
            echo "<td>" . htmlspecialchars($table) . "</td>";
            echo "<td>" . htmlspecialchars($column) . "</td>";
            echo "<td>" . badge($exists) . "</td>";
            echo "</tr>";
            
            if (!$exists) {
                $missingFks[] = "$table.$column";
            }
        }
    }
    echo "</table>";
    
    if (!empty($missingFks)) {
        echo "<div class='alert alert-warning'>";
        echo "<h5>⚠️ FALTAN " . count($missingFks) . " FOREIGN KEYS</h5>";
        echo "<p>Estas FK faltan y deben agregarse para que el backup se ordene correctamente:</p>";
        echo "<ul>";
        foreach ($missingFks as $fk) {
            echo "<li><code>$fk</code></li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    echo "</div></div>";

    // ============================================
    // 4. VERIFICAR DEFAULT EN TIMESTAMPS
    // ============================================
    echo "<div class='section-title'>⏰ 4. DEFAULT EN TIMESTAMPS</div>";
    
    $stmt = $pdo->query("
        SELECT 
            table_name,
            column_name,
            column_default
        FROM information_schema.columns
        WHERE data_type = 'timestamp without time zone'
        AND table_schema = 'public'
        ORDER BY table_name, column_name
    ");
    $timestamps = $stmt->fetchAll();
    
    echo "<div class='card'><div class='card-body'>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<tr><th>Tabla</th><th>Columna</th><th>Default</th><th>Estado</th></tr>";
    
    $missingDefaults = [];
    foreach ($timestamps as $ts) {
        $hasDefault = $ts['column_default'] !== null && strpos($ts['column_default'], 'now()') !== false;
        echo "<tr>";
        echo "<td>" . htmlspecialchars($ts['table_name']) . "</td>";
        echo "<td>" . htmlspecialchars($ts['column_name']) . "</td>";
        echo "<td><code>" . htmlspecialchars($ts['column_default'] ?? 'NULL') . "</code></td>";
        echo "<td>" . badge($hasDefault) . "</td>";
        echo "</tr>";
        
        if (!$hasDefault) {
            $missingDefaults[] = "{$ts['table_name']}.{$ts['column_name']}";
        }
    }
    echo "</table>";
    
    if (!empty($missingDefaults)) {
        echo "<div class='alert alert-warning'>";
        echo "<h5>⚠️ FALTAN " . count($missingDefaults) . " DEFAULT NOW()</h5>";
        echo "<ul>";
        foreach ($missingDefaults as $md) {
            echo "<li><code>$md</code></li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    echo "</div></div>";

    // ============================================
    // 5. VERIFICAR ÍNDICES
    // ============================================
    echo "<div class='section-title'>📇 5. ÍNDICES</div>";
    
    $stmt = $pdo->query("
        SELECT 
            t.relname AS table_name,
            i.relname AS index_name
        FROM pg_index idx
        JOIN pg_class i ON idx.indexrelid = i.oid
        JOIN pg_class t ON idx.indrelid = t.oid
        WHERE t.relnamespace = (SELECT oid FROM pg_namespace WHERE nspname = 'public')
        AND t.relname IN (
            SELECT tablename FROM pg_tables WHERE schemaname = 'public'
        )
        ORDER BY t.relname, i.relname
    ");
    $indexes = $stmt->fetchAll();
    
    echo "<div class='card'><div class='card-body'>";
    echo "<p>Total de índices: <strong>" . count($indexes) . "</strong></p>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<tr><th>Tabla</th><th>Índice</th></tr>";
    foreach ($indexes as $idx) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($idx['table_name']) . "</td>";
        echo "<td>" . htmlspecialchars($idx['index_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table></div></div>";

    // ============================================
    // 6. ORDEN CORRECTO DE TABLAS
    // ============================================
    echo "<div class='section-title'>📊 6. ORDEN CORRECTO DE TABLAS</div>";
    
    // Simular el orden que debería tener
    $expectedOrder = [
        'users',
        'tickets',
        'diagnosticos',
        'pruebas_funcionamiento',
        'actas_entrega',
        'audit_log',
        'security_questions',
        'ip_blacklist',
        'rate_limit',
        'security_logs'
    ];
    
    echo "<div class='card'><div class='card-body'>";
    echo "<p>El backup debe salir en este orden:</p>";
    echo "<ol>";
    foreach ($expectedOrder as $table) {
        $exists = in_array($table, $tables);
        echo "<li>" . htmlspecialchars($table) . " " . badge($exists) . "</li>";
    }
    echo "</ol>";
    echo "</div></div>";

    // ============================================
    // 7. SCRIPT PARA AGREGAR FK FALTANTES
    // ============================================
    if (!empty($missingFks)) {
        echo "<div class='section-title'>🛠️ 7. SCRIPT PARA AGREGAR FK FALTANTES</div>";
        
        echo "<div class='card'><div class='card-body'>";
        echo "<p>Ejecuta este SQL para agregar las FK que faltan:</p>";
        echo "<pre>";
        
        $fkScripts = [
            'tickets.user_id' => "ALTER TABLE tickets ADD CONSTRAINT tickets_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id);",
            'tickets.technician_id' => "ALTER TABLE tickets ADD CONSTRAINT tickets_technician_id_fkey FOREIGN KEY (technician_id) REFERENCES users(id);",
            'diagnosticos.ticket_id' => "ALTER TABLE diagnosticos ADD CONSTRAINT diagnosticos_ticket_id_fkey FOREIGN KEY (ticket_id) REFERENCES tickets(id);",
            'diagnosticos.technician_id' => "ALTER TABLE diagnosticos ADD CONSTRAINT diagnosticos_technician_id_fkey FOREIGN KEY (technician_id) REFERENCES users(id);",
            'pruebas_funcionamiento.ticket_id' => "ALTER TABLE pruebas_funcionamiento ADD CONSTRAINT pruebas_funcionamiento_ticket_id_fkey FOREIGN KEY (ticket_id) REFERENCES tickets(id);",
            'pruebas_funcionamiento.technician_id' => "ALTER TABLE pruebas_funcionamiento ADD CONSTRAINT pruebas_funcionamiento_technician_id_fkey FOREIGN KEY (technician_id) REFERENCES users(id);",
            'actas_entrega.ticket_id' => "ALTER TABLE actas_entrega ADD CONSTRAINT actas_entrega_ticket_id_fkey FOREIGN KEY (ticket_id) REFERENCES tickets(id);",
            'actas_entrega.generated_by' => "ALTER TABLE actas_entrega ADD CONSTRAINT actas_entrega_generated_by_fkey FOREIGN KEY (generated_by) REFERENCES users(id);",
            'audit_log.user_id' => "ALTER TABLE audit_log ADD CONSTRAINT audit_log_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id);",
            'security_questions.user_id' => "ALTER TABLE security_questions ADD CONSTRAINT security_questions_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id);",
        ];
        
        foreach ($missingFks as $fk) {
            if (isset($fkScripts[$fk])) {
                echo htmlspecialchars($fkScripts[$fk]) . "\n";
            }
        }
        echo "</pre>";
        echo "</div></div>";
    }

    // ============================================
    // 8. SCRIPT PARA AGREGAR DEFAULT FALTANTES
    // ============================================
    if (!empty($missingDefaults)) {
        echo "<div class='section-title'>🛠️ 8. SCRIPT PARA AGREGAR DEFAULT FALTANTES</div>";
        
        echo "<div class='card'><div class='card-body'>";
        echo "<p>Ejecuta este SQL para agregar los DEFAULT que faltan:</p>";
        echo "<pre>";
        foreach ($missingDefaults as $md) {
            echo "ALTER TABLE " . explode('.', $md)[0] . " ALTER COLUMN " . explode('.', $md)[1] . " SET DEFAULT NOW();\n";
        }
        echo "</pre>";
        echo "</div></div>";
    }

    // ============================================
    // 9. RESUMEN FINAL
    // ============================================
    echo "<div class='section-title'>📋 9. RESUMEN FINAL</div>";
    
    $totalIssues = count($missingFks) + count($missingDefaults);
    
    echo "<div class='card'><div class='card-body'>";
    
    if ($totalIssues === 0) {
        echo "<div class='alert alert-success'>";
        echo "<h4>✅ TODO ESTÁ CORRECTO</h4>";
        echo "<p>La base de datos está lista para hacer el backup.</p>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-danger'>";
        echo "<h4>❌ HAY $totalIssues PROBLEMAS</h4>";
        echo "<ul>";
        if (count($missingFks) > 0) {
            echo "<li><strong>" . count($missingFks) . "</strong> Foreign Keys faltantes</li>";
        }
        if (count($missingDefaults) > 0) {
            echo "<li><strong>" . count($missingDefaults) . "</strong> DEFAULT faltantes</li>";
        }
        echo "</ul>";
        echo "<p>Ejecuta los scripts de las secciones 7 y 8 para corregirlos.</p>";
        echo "</div>";
    }
    
    echo "</div></div>";

    // ============================================
    // 10. BOTONES
    // ============================================
    echo "<div class='text-center mt-4 mb-4'>";
    echo "<a href='backup.php' class='btn btn-primary btn-lg mr-2'>";
    echo "<i class='fas fa-database mr-2'></i> Ir a Backup";
    echo "</a>";
    echo "<a href='index.php' class='btn btn-success btn-lg'>";
    echo "<i class='fas fa-home mr-2'></i> Ir al Dashboard";
    echo "</a>";
    echo "</div>";
    ?>

</div>
</body>
</html>