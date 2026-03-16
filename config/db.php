<?php
/**
 * config/db.php
 * Database connection using PDO.
 * Credentials are loaded from db_config.php (easier to manage separately).
 */
require_once __DIR__ . '/db_config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // ⚠ Never show raw DB errors to users in production — log them instead
    error_log("DB Connection Error: " . $e->getMessage());
    die("<div style='font-family:sans-serif;color:#991b1b;padding:20px;background:#fee2e2;border-radius:8px;margin:20px'>
        <strong>⚠ Database Connection Failed</strong><br>
        Please check that WAMP/XAMPP is running and the database name is correct.
    </div>");
}
?>