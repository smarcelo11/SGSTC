<?php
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

    // ============================================
    // 1. CREAR TABLA users
    // ============================================
    $sql = "
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            twofa_secret VARCHAR(255),
            twofa_enabled SMALLINT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT NOW(),
            updated_at TIMESTAMP NOT NULL DEFAULT NOW()
        );
    ";

    $pdo->exec($sql);
    echo "✅ Tabla 'users' creada/verificada correctamente.\n<br>";

    // ============================================
    // 2. VERIFICAR SI EL USUARIO ADMIN YA EXISTE
    // ============================================
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
    $stmt->execute([':username' => 'admin']);
    $existingUser = $stmt->fetch();

    if ($existingUser) {
        echo "⚠️ El usuario 'admin' ya existe. ID: " . $existingUser['id'] . "\n<br>";
    } else {
        // ============================================
        // 3. CREAR USUARIO DE PRUEBA
        // ============================================
        $username = 'admin';
        $password = 'Admin1234!';
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (
                username, 
                password_hash, 
                twofa_secret,
                twofa_enabled,
                is_active,
                created_at, 
                updated_at
            ) VALUES (
                :username, 
                :password_hash, 
                :twofa_secret,
                :twofa_enabled,
                :is_active,
                NOW(), 
                NOW()
            )
        ");

        $stmt->execute([
            ':username' => $username,
            ':password_hash' => $passwordHash,
            ':twofa_secret' => null,
            ':twofa_enabled' => 0,
            ':is_active' => 1
        ]);

        $userId = $pdo->lastInsertId();
        
        echo "✅ Usuario de prueba creado exitosamente.\n<br>";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n<br>";
        echo "📋 DATOS DE ACCESO:\n<br>";
        echo "   • Usuario: <strong>admin</strong>\n<br>";
        echo "   • Contraseña: <strong>Admin1234!</strong>\n<br>";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n<br>";
        echo "🔐 Guarda estas credenciales en un lugar seguro.\n<br>";
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo '❌ Error: ' . $e->getMessage();
}