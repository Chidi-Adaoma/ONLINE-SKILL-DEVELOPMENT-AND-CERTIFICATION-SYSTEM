<?php
// Start session for user management
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define DB Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'kp');
define('DB_USER', 'root');
define('DB_PASS', '');

// Attempt PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (\PDOException $e) {
    // In production, log error details and show a generic message.
    error_log("Database Connection Error: " . $e->getMessage());
    die("<div style='padding: 20px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'>
            <h1>System Error</h1>
            <p>We are currently experiencing technical difficulties. Please try again later.</p>
         </div>");
}
?>