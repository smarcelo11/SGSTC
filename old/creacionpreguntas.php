<?php
// create_security_questions_table.php - Crear tabla de preguntas de seguridad
declare(strict_types=1);

// ============================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================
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
        <title>Crear tabla de preguntas de seguridad</title>
        <link href='css/sb-admin-2.min.css' rel='stylesheet'>
        <style>
            body { padding: 30px; background: #f8f9fc; }
            .container { max-width: 700px; margin: 0 auto; }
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
                <i class='fas fa-shield-alt mr-2'></i> Creación de tabla: security_questions
            </h6>
        </div>
        <div class='card-body'>";

    // ============================================
    // 1. VERIFICAR SI LA TABLA YA EXISTE
    // ============================================
    $stmt = $pdo->query("
        SELECT EXISTS (
            SELECT 1 
            FROM information_schema.tables 
            WHERE table_name = 'security_questions'
        )
    ");
    $tableExists = $stmt->fetchColumn();

    if ($tableExists) {
        echo "<div class='alert alert-warning'>";
        echo "<i class='fas fa-exclamation-triangle mr-2'></i>";
        echo "La tabla <strong>security_questions</strong> ya existe.";
        echo "</div>";
        
        // Mostrar estructura actual
        echo "<h5 class='mt-3'>📊 Estructura actual:</h5>";
        $stmt = $pdo->query("
            SELECT 
                column_name,
                data_type,
                is_nullable,
                column_default
            FROM information_schema.columns
            WHERE table_name = 'security_questions'
            ORDER BY ordinal_position
        ");
        $columns = $stmt->fetchAll();
        
        echo "<div class='table-responsive'>";
        echo "<table class='table table-bordered table-hover'>";
        echo "<thead class='thead-light'>
            <tr>
                <th>Columna</th>
                <th>Tipo</th>
                <th>Nulo</th>
                <th>Valor por defecto</th>
            </tr>
        </thead>
        <tbody>";
        
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($col['column_name']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($col['data_type']) . "</td>";
            echo "<td>" . ($col['is_nullable'] === 'YES' ? '✅ Sí' : '❌ No') . "</td>";
            echo "<td>" . ($col['column_default'] ?: 'Ninguno') . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table></div>";
        
        echo "<hr>";
        echo "<div class='alert alert-info'>";
        echo "<i class='fas fa-info-circle mr-2'></i>";
        echo "La tabla ya existe. No es necesario crearla nuevamente.";
        echo "</div>";
        
    } else {
        // ============================================
        // 2. CREAR LA TABLA
        // ============================================
        echo "<h5>📝 Creando tabla...</h5>";
        
        $sql = "
            CREATE TABLE security_questions (
                id SERIAL PRIMARY KEY,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                question_1 TEXT NOT NULL,
                answer_1 TEXT NOT NULL,
                question_2 TEXT NOT NULL,
                answer_2 TEXT NOT NULL,
                question_3 TEXT NOT NULL,
                answer_3 TEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMP NOT NULL DEFAULT NOW()
            )
        ";
        
        $pdo->exec($sql);
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle mr-2'></i>";
        echo "✅ Tabla <strong>security_questions</strong> creada exitosamente.";
        echo "</div>";

        // ============================================
        // 3. CREAR ÍNDICES
        // ============================================
        echo "<h5>📝 Creando índices...</h5>";
        
        // Índice para búsquedas rápidas por user_id
        $pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_security_questions_user_id 
            ON security_questions(user_id)
        ");
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle mr-2'></i>";
        echo "✅ Índice <strong>idx_security_questions_user_id</strong> creado.";
        echo "</div>";

        // Índice adicional para búsquedas por pregunta (opcional)
        $pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_security_questions_question_1 
            ON security_questions(question_1)
        ");
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle mr-2'></i>";
        echo "✅ Índice <strong>idx_security_questions_question_1</strong> creado.";
        echo "</div>";

        // ============================================
        // 4. VERIFICAR LA CREACIÓN
        // ============================================
        echo "<h5>📊 Verificando estructura...</h5>";
        
        $stmt = $pdo->query("
            SELECT 
                column_name,
                data_type,
                is_nullable,
                column_default
            FROM information_schema.columns
            WHERE table_name = 'security_questions'
            ORDER BY ordinal_position
        ");
        $columns = $stmt->fetchAll();
        
        echo "<div class='table-responsive'>";
        echo "<table class='table table-bordered table-hover'>";
        echo "<thead class='thead-light'>
            <tr>
                <th>Columna</th>
                <th>Tipo</th>
                <th>Nulo</th>
                <th>Valor por defecto</th>
            </tr>
        </thead>
        <tbody>";
        
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($col['column_name']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($col['data_type']) . "</td>";
            echo "<td>" . ($col['is_nullable'] === 'YES' ? '✅ Sí' : '❌ No') . "</td>";
            echo "<td>" . ($col['column_default'] ?: 'Ninguno') . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table></div>";
        
        // ============================================
        // 5. CONTAR REGISTROS EXISTENTES
        // ============================================
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM security_questions");
        $total = $stmt->fetchColumn();
        
        echo "<div class='alert alert-info'>";
        echo "<i class='fas fa-database mr-2'></i>";
        echo "Total de registros en la tabla: <strong>" . number_format($total) . "</strong>";
        echo "</div>";
    }

    // ============================================
    // 6. VERIFICAR TABLAS RELACIONADAS
    // ============================================
    echo "<hr>";
    echo "<h5>🔗 Verificando relaciones...</h5>";
    
    // Verificar que la tabla users existe
    $stmt = $pdo->query("
        SELECT EXISTS (
            SELECT 1 
            FROM information_schema.tables 
            WHERE table_name = 'users'
        )
    ");
    $usersExists = $stmt->fetchColumn();
    
    if ($usersExists) {
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle mr-2'></i>";
        echo "✅ Tabla <strong>users</strong> existe. La relación FK funcionará correctamente.";
        echo "</div>";
        
        // Contar usuarios
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $totalUsers = $stmt->fetchColumn();
        echo "<div class='alert alert-info'>";
        echo "<i class='fas fa-users mr-2'></i>";
        echo "Total de usuarios registrados: <strong>" . number_format($totalUsers) . "</strong>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-danger'>";
        echo "<i class='fas fa-exclamation-triangle mr-2'></i>";
        echo "⚠️ La tabla <strong>users</strong> no existe. La FK no funcionará.";
        echo "</div>";
    }

    // ============================================
    // 7. RESUMEN FINAL
    // ============================================
    echo "<hr>";
    echo "<div class='card border-left-success shadow'>";
    echo "<div class='card-body'>";
    echo "<h5 class='text-success'><i class='fas fa-check-circle mr-2'></i> Resumen</h5>";
    echo "<ul class='list-unstyled'>";
    echo "<li><i class='fas fa-table text-primary mr-2'></i> <strong>Tabla:</strong> security_questions</li>";
    echo "<li><i class='fas fa-key text-warning mr-2'></i> <strong>Llave primaria:</strong> id (SERIAL)</li>";
    echo "<li><i class='fas fa-link text-info mr-2'></i> <strong>Relación:</strong> user_id → users(id)</li>";
    echo "<li><i class='fas fa-list text-success mr-2'></i> <strong>Índices:</strong> 2 creados</li>";
    echo "</ul>";
    echo "</div></div>";

    // ============================================
    // 8. BOTONES DE ACCIÓN
    // ============================================
    echo "<hr>";
    echo "<div class='text-center'>";
    echo "<a href='register_user.php' class='btn btn-primary btn-lg'>";
    echo "<i class='fas fa-user-plus mr-2'></i> Registrar Usuario";
    echo "</a>";
    echo " ";
    echo "<a href='index.php' class='btn btn-success btn-lg'>";
    echo "<i class='fas fa-home mr-2'></i> Volver al Dashboard";
    echo "</a>";
    echo "</div>";

    echo "</div></div></div></body></html>";

} catch (PDOException $e) {
    http_response_code(500);
    echo "<div class='container'>";
    echo "<div class='alert alert-danger'>";
    echo "<h4><i class='fas fa-times-circle mr-2'></i> Error</h4>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    
    // Mostrar más detalles del error
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "<p>⚠️ La tabla ya existe o hay un conflicto con el nombre.</p>";
    }
    if (strpos($e->getMessage(), 'users') !== false) {
        echo "<p>⚠️ Asegúrate de que la tabla <strong>users</strong> exista antes de crear security_questions.</p>";
    }
    
    echo "</div></div>";
}
?>