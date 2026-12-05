<?php
declare(strict_types=1);

// ============================================
// SCRIPT PARA ACTUALIZAR LA TABLA users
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

    echo "✅ Conexión exitosa.\n<br>";

    // ============================================
    // 1. AGREGAR COLUMNA full_name
    // ============================================
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(120)");
        echo "✅ Columna 'full_name' agregada.\n<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already exists') !== false) {
            echo "⚠️ La columna 'full_name' ya existe.\n<br>";
        } else {
            throw $e;
        }
    }

    // ============================================
    // 2. AGREGAR COLUMNA role
    // ============================================
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(20) DEFAULT 'empleado'");
        echo "✅ Columna 'role' agregada.\n<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already exists') !== false) {
            echo "⚠️ La columna 'role' ya existe.\n<br>";
        } else {
            throw $e;
        }
    }

    // ============================================
    // 3. ACTUALIZAR VALORES EXISTENTES
    // ============================================
    // Actualizar full_name con username si está vacío
    $stmt = $pdo->exec("UPDATE users SET full_name = username WHERE full_name IS NULL OR full_name = ''");
    echo "✅ Valores de 'full_name' actualizados.\n<br>";

    // Actualizar role con 'empleado' si está vacío
    $stmt = $pdo->exec("UPDATE users SET role = 'empleado' WHERE role IS NULL OR role = ''");
    echo "✅ Valores de 'role' actualizados.\n<br>";

    // ============================================
    // 4. HACER NOT NULL
    // ============================================
    try {
        $pdo->exec("ALTER TABLE users ALTER COLUMN full_name SET NOT NULL");
        echo "✅ 'full_name' ahora es NOT NULL.\n<br>";
    } catch (PDOException $e) {
        echo "⚠️ No se pudo hacer NOT NULL: " . $e->getMessage() . "\n<br>";
    }

    try {
        $pdo->exec("ALTER TABLE users ALTER COLUMN role SET NOT NULL");
        echo "✅ 'role' ahora es NOT NULL.\n<br>";
    } catch (PDOException $e) {
        echo "⚠️ No se pudo hacer NOT NULL: " . $e->getMessage() . "\n<br>";
    }

    // ============================================
    // 5. VERIFICAR ESTRUCTURA FINAL
    // ============================================
    $stmt = $pdo->query("
        SELECT column_name, data_type, is_nullable
        FROM information_schema.columns
        WHERE table_name = 'users'
        ORDER BY ordinal_position
    ");
    $columns = $stmt->fetchAll();

    echo "\n<br>📊 **Estructura final de la tabla 'users':**\n<br>";
    echo "<pre>";
    foreach ($columns as $col) {
        echo "• {$col['column_name']} ({$col['data_type']}) - " . 
             ($col['is_nullable'] === 'YES' ? 'nullable' : 'NOT NULL') . "\n<br>";
    }
    echo "</pre>";

    echo "\n<br>✅ **Actualización completada exitosamente.**\n<br>";

} catch (PDOException $e) {
    http_response_code(500);
    echo '❌ Error: ' . $e->getMessage() . "\n<br>";
}