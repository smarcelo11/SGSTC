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

    $sql = "
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            role VARCHAR(20) NOT NULL,
            is_active SMALLINT NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT NOW(),
            updated_at TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS tickets (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES users(id),
            technician_id INTEGER REFERENCES users(id),
            subject VARCHAR(150) NOT NULL,
            description TEXT NOT NULL,
            priority VARCHAR(20) NOT NULL DEFAULT 'media',
            status VARCHAR(20) NOT NULL DEFAULT 'abierto',
            created_at TIMESTAMP NOT NULL DEFAULT NOW(),
            updated_at TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS diagnosticos (
            id SERIAL PRIMARY KEY,
            ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
            technician_id INTEGER NOT NULL REFERENCES users(id),
            diagnosis TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS pruebas_funcionamiento (
            id SERIAL PRIMARY KEY,
            ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
            technician_id INTEGER NOT NULL REFERENCES users(id),
            result TEXT NOT NULL,
            passed SMALLINT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS actas_entrega (
            id SERIAL PRIMARY KEY,
            ticket_id INTEGER NOT NULL UNIQUE REFERENCES tickets(id) ON DELETE CASCADE,
            generated_by INTEGER NOT NULL REFERENCES users(id),
            signed SMALLINT NOT NULL DEFAULT 0,
            signed_at TIMESTAMP,
            created_at TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS audit_log (
            id SERIAL PRIMARY KEY,
            user_id INTEGER REFERENCES users(id),
            action VARCHAR(100) NOT NULL,
            details TEXT,
            created_at TIMESTAMP NOT NULL DEFAULT NOW()
        );
    ";

    $pdo->exec($sql);
    echo 'Tablas creadas correctamente.';
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error al crear las tablas: ' . $e->getMessage();
}