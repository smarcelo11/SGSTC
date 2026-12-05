<?php
declare(strict_types=1);

class Firewall
{
    private PDO $pdo;
    private array $blacklist = [];
    private array $ratelimit = [
        'login' => ['max' => 10, 'window' => 60],
        'api' => ['max' => 100, 'window' => 60],
        'search' => ['max' => 30, 'window' => 60],
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->create_tables();
        $this->load_blacklist();
    }

    private function load_blacklist(): void
    {
        $stmt = $this->pdo->query("SELECT ip FROM ip_blacklist WHERE expires > NOW()");
        $this->blacklist = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function is_blocked(?string $ip = null): bool
    {
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return in_array($ip, $this->blacklist, true);
    }

    public function check_rate_limit(string $action, ?string $ip = null): bool
    {
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        if (!isset($this->ratelimit[$action])) {
            return true;
        }

        $window = (int)$this->ratelimit[$action]['window'];
        $max = (int)$this->ratelimit[$action]['max'];

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM rate_limit
             WHERE ip = :ip
               AND action = :action
               AND request_time > NOW() - (:window || ' seconds')::interval"
        );
        $stmt->execute([
            ':ip' => $ip,
            ':action' => $action,
            ':window' => $window,
        ]);

        $count = (int)$stmt->fetchColumn();

        if ($count >= $max) {
            $this->add_to_blacklist($ip, 'Rate limit exceeded');
            return false;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO rate_limit (ip, action, request_time)
             VALUES (:ip, :action, NOW())"
        );
        $stmt->execute([
            ':ip' => $ip,
            ':action' => $action,
        ]);

        return true;
    }

    private function add_to_blacklist(string $ip, string $reason): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO ip_blacklist (ip, reason, expires, created_at)
             VALUES (:ip, :reason, NOW() + INTERVAL '1 day', NOW())
             ON CONFLICT (ip)
             DO UPDATE SET
                 reason = EXCLUDED.reason,
                 expires = EXCLUDED.expires"
        );
        $stmt->execute([
            ':ip' => $ip,
            ':reason' => $reason,
        ]);
    }

    public function create_tables(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS rate_limit (
                id SERIAL PRIMARY KEY,
                ip VARCHAR(45) NOT NULL,
                action VARCHAR(50) NOT NULL,
                request_time TIMESTAMP NOT NULL DEFAULT NOW()
            )
        ");

        $this->pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_rate_limit_ip_action_time
            ON rate_limit (ip, action, request_time)
        ");

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS ip_blacklist (
                ip VARCHAR(45) PRIMARY KEY,
                reason TEXT,
                expires TIMESTAMP NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT NOW()
            )
        ");

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS security_logs (
                id SERIAL PRIMARY KEY,
                ip VARCHAR(45) NOT NULL,
                event_type VARCHAR(100) NOT NULL,
                details JSONB,
                created_at TIMESTAMP NOT NULL DEFAULT NOW()
            )
        ");

        $this->pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_security_logs_ip_time
            ON security_logs (ip, created_at)
        ");
    }

    public function log_event(string $event_type, array $details = []): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $stmt = $this->pdo->prepare(
            "INSERT INTO security_logs (ip, event_type, details)
             VALUES (:ip, :event_type, CAST(:details AS jsonb))"
        );

        $stmt->execute([
            ':ip' => $ip,
            ':event_type' => $event_type,
            ':details' => json_encode($details, JSON_UNESCAPED_UNICODE),
        ]);
    }
}