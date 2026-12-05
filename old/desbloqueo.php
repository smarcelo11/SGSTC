<?php
// unblock_ip.php - Desbloquear IP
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
    <head><title>Desbloquear IP</title></head>
    <body style='font-family: Arial; padding: 20px;'>";

    // Obtener la IP del visitante
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    echo "<h2>🔓 Desbloqueando IP: <code>$ip</code></h2>";

    // 1. Verificar si está en blacklist
    $stmt = $pdo->prepare("SELECT ip, reason, expires FROM ip_blacklist WHERE ip = :ip");
    $stmt->execute([':ip' => $ip]);
    $blocked = $stmt->fetch();

    if ($blocked) {
        echo "<p>⚠️ IP <code>$ip</code> está bloqueada.</p>";
        echo "<ul>";
        echo "<li><strong>Razón:</strong> " . htmlspecialchars($blocked['reason']) . "</li>";
        echo "<li><strong>Expira:</strong> " . $blocked['expires'] . "</li>";
        echo "</ul>";
        
        // Eliminar de blacklist
        $stmt = $pdo->prepare("DELETE FROM ip_blacklist WHERE ip = :ip");
        $stmt->execute([':ip' => $ip]);
        echo "<p style='color: green;'>✅ IP <code>$ip</code> eliminada de la blacklist.</p>";
    } else {
        echo "<p>✅ IP <code>$ip</code> no está en la blacklist.</p>";
    }

    // 2. Eliminar intentos de rate limit
    $stmt = $pdo->prepare("DELETE FROM rate_limit WHERE ip = :ip");
    $stmt->execute([':ip' => $ip]);
    echo "<p>✅ Intentos de rate limit eliminados para <code>$ip</code>.</p>";

    // 3. Mostrar estadísticas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM ip_blacklist");
    $totalBlacklist = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM rate_limit");
    $totalRateLimit = $stmt->fetchColumn();

    echo "<hr>";
    echo "<h3>📊 Estadísticas actuales:</h3>";
    echo "<ul>";
    echo "<li><strong>IP en blacklist:</strong> " . $totalBlacklist . "</li>";
    echo "<li><strong>Intentos en rate_limit:</strong> " . $totalRateLimit . "</li>";
    echo "</ul>";

    echo "<hr>";
    echo "<div style='margin-top: 20px;'>";
    echo "<a href='login.php' style='background: #4e73df; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir al Login</a>";
    echo " ";
    echo "<a href='index.php' style='background: #1cc88a; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir al Dashboard</a>";
    echo "</div>";

    echo "</body></html>";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>