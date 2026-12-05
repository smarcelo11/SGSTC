<?php
declare(strict_types=1);

class AuthSystem
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function authenticate(string $username, string $password, ?string $twofaCode = null): array
    {
        $username = trim($username);

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'error' => 'Usuario y contraseña son obligatorios.'
            ];
        }

        $stmt = $this->pdo->prepare(
            "SELECT id, username, password_hash, twofa_secret, twofa_enabled, is_active
             FROM users
             WHERE username = :username
             LIMIT 1"
        );
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user === false || !is_array($user)) {
            return [
                'success' => false,
                'error' => 'Credenciales inválidas.'
            ];
        }

        if (isset($user['is_active']) && (int)$user['is_active'] !== 1) {
            return [
                'success' => false,
                'error' => 'La cuenta está desactivada.'
            ];
        }

        if (!isset($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
            return [
                'success' => false,
                'error' => 'Credenciales inválidas.'
            ];
        }

        if (!empty($user['twofa_enabled'])) {
            if ($twofaCode === null || trim($twofaCode) === '') {
                return [
                    'success' => false,
                    'error' => 'Se requiere código 2FA.'
                ];
            }

            if (!$this->verifyTwoFactorCode((string)$user['twofa_secret'], trim($twofaCode))) {
                return [
                    'success' => false,
                    'error' => 'Código 2FA inválido.'
                ];
            }
        }

        return [
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username']
            ]
        ];
    }

    private function verifyTwoFactorCode(string $secret, string $code): bool
    {
        return hash_equals(trim($secret), trim($code));
    }
}