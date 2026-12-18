<?php
/**
 * SendIn — Pure PHP 8+ MariaDB PDO Connection (config/database.php)
 * Reads credentials strictly from environment variables (matching webserver/docker-compose.yml & cek-db.php).
 * Never hardcodes database passwords.
 */

declare(strict_types=1);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException(
            'Ekstensi PHP pdo_mysql belum aktif di container webserver. Jalankan `docker compose up -d --build` di folder webserver/.'
        );
    }

    $host = getenv('DB_HOST') ?: 'dbserver';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'appdb';
    $user = getenv('DB_USER') ?: 'appuser';
    $pass = getenv('DB_PASSWORD');

    if ($pass === false || $pass === '') {
        throw new RuntimeException(
            'Environment variable DB_PASSWORD belum tersedia di container webserver.'
        );
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
