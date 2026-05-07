<?php
/**
 * Koneksi Database (PDO)
 * Menggunakan environment variable agar mudah dikonfigurasi via Docker
 */

function getDB(): PDO
{
    // Ambil konfigurasi dari environment variable (di-set di docker-compose.yml)
    $host = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'db';
    $port = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306';
    $name = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: 'bi_dashboard';
    $user = $_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'bi_user';
    $pass = $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: 'bi_password';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Tampilkan pesan error yang ramah (jangan expose detail di production)
        http_response_code(500);
        die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
    }
}
