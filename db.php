<?php
/**
 * Database connection (mysqli).
 *
 * Configuration is read from environment variables, falling back to
 * config.php (gitignored) if present, then to local-dev defaults.
 *
 * Environment variables:
 *   DB_HOST, DB_USER, DB_PASS, DB_NAME
 *
 * Copy config.example.php to config.php for local development, or set
 * the environment variables in production. Never commit real credentials.
 */

$config = [];
if (file_exists(__DIR__ . '/config.php')) {
    $config = require __DIR__ . '/config.php';
}

$servername = getenv('DB_HOST') ?: ($config['db_host'] ?? 'localhost');
$username   = getenv('DB_USER') ?: ($config['db_user'] ?? 'root');
$password   = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($config['db_pass'] ?? '');
$dbname     = getenv('DB_NAME') ?: ($config['db_name'] ?? 'studySystem');

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Log the real error server-side; show a generic message to the user.
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection failed. Please try again later.');
}

$conn->set_charset('utf8mb4');
