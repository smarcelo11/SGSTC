<?php
// setup_admin.php - Crear tabla users y usuario admin de prueba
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
        <title>Configuración de usuario admin</title>
        <link href='css/sb-admin-2.min.css' rel='stylesheet'>
        <style>
            body { padding: 30px; background: #f8f9fc; }
            .container { max-width: 600px; margin: 0 auto; }
            .card { border-radius: 10px; }
        </style>
    </head>
    <body>
    <div class='container'>";

    echo "<div class='card shadow mb-4'>
        <div class='card-header py-3'>
            <h6 class='m-0 font-weight-bold text-primary'>
                <i class='fas fa-user-cog mr-2'></i> Configuración de usuario administrador
            </h6>
        </div>
        <div class='card-body'>";

    // ============================================
    // 1. CREAR TABLA users
    // ============================================
    $sql = "
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'empleado',
            twofa_secret VARCHAR(255),
            twofa_enabled SMALLINT NOT NULL DEFAULT 0,
            session_token VARCHAR(255),
            is_active SMALLINT NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT NOW(),
            updated_at TIMESTAMP NOT NULL DEFAULT NOW()
        );
    ";

    $pdo->exec($sql);
    echo "<div class='alert alert-success'><i class='fas fa-check-circle mr-2'></i> Tabla 'users' creada/verificada correctamente.</div>";

    // ============================================
    // 2. VERIFICAR SI EL USUARIO ADMIN YA EXISTE
    // ============================================
    $stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE username = :username");
    $stmt->execute([':username' => 'admin']);
    $existingUser = $stmt->fetch();

    if ($existingUser) {
        echo "<div class='alert alert-warning'>";
        echo "<i class='fas fa-exclamation-triangle mr-2'></i>";
        echo "El usuario <strong>admin</strong> ya existe.<br>";
        echo "ID: " . $existingUser['id'] . " | Nombre: " . htmlspecialchars($existingUser['full_name']) . " | Rol: " . ucfirst($existingUser['role']);
        echo "</div>";
    } else {
        // ============================================
        // 3. CREAR USUARIO ADMIN
        // ============================================
        $username = 'admin';
        $password = 'Admin1234!';
        $fullName = 'Administrador del Sistema';
        $role = 'admin';
        
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $sessionToken = bin2hex(random_bytes(32));

        $stmt = $pdo->prepare("
            INSERT INTO users (
                username,
                password_hash,
                full_name,
                role,
                twofa_secret,
                twofa_enabled,
                session_token,
                is_active,
                created_at,
                updated_at
            ) VALUES (
                :username,
                :password_hash,
                :full_name,
                :role,
                :twofa_secret,
                :twofa_enabled,
                :session_token,
                :is_active,
                NOW(),
                NOW()
            )
        ");

        $stmt->execute([
            ':username' => $username,
            ':password_hash' => $passwordHash,
            ':full_name' => $fullName,
            ':role' => $role,
            ':twofa_secret' => null,
            ':twofa_enabled' => 0,
            ':session_token' => $sessionToken,
            ':is_active' => 1
        ]);

        $userId = $pdo->lastInsertId();

        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle mr-2'></i>";
        echo "Usuario <strong>admin</strong> creado exitosamente.";
        echo "</div>";

        // Mostrar credenciales
        echo "<div class='card border-left-primary shadow mt-3'>";
        echo "<div class='card-body'>";
        echo "<h5 class='text-primary'><i class='fas fa-key mr-2'></i> Credenciales de acceso</h5>";
        echo "<div class='user-card' style='background: #f8f9fc; padding: 15px; border-radius: 8px;'>";
        echo "<p class='mb-1'><strong>👤 Usuario:</strong> <code style='font-size: 1.1rem;'>admin</code></p>";
        echo "<p class='mb-0'><strong>🔑 Contraseña:</strong> <code style='font-size: 1.1rem;'>Admin1234!</code></p>";
        echo "</div>";
        echo "<div class='mt-2 text-muted small'>";
        echo "<i class='fas fa-info-circle mr-1'></i>";
        echo "Rol: <strong>Administrador</strong> | ID: " . $userId;
        echo "</div>";
        echo "</div></div>";
    }

    // ============================================
    // 4. RESUMEN
    // ============================================
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $totalUsers = $stmt->fetchColumn();

    echo "<hr>";
    echo "<div class='d-flex justify-content-between align-items-center'>";
    echo "<span><i class='fas fa-users text-primary mr-2'></i> <strong>Total de usuarios:</strong> " . $totalUsers . "</span>";
    echo "<a href='login.php' class='btn btn-primary'>";
    echo "<i class='fas fa-sign-in-alt mr-2'></i> Ir al Login";
    echo "</a>";
    echo "</div>";

    echo "</div></div></div></body></html>";

} catch (PDOException $e) {
    http_response_code(500);
    echo "<div class='alert alert-danger'>❌ Error: " . $e->getMessage() . "</div>";
}
?>