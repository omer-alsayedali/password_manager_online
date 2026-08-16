<?php
/**
 * includes/db.php
 * ─────────────────────────────────────────────────────────────
 * Database connection using PDO (PHP Data Objects).
 * PDO gives us prepared statements out-of-the-box, which
 * prevents SQL injection automatically.
 *
 * HOW TO USE:
 *   require_once __DIR__ . '/../includes/db.php';
 *   // $pdo is now available as a PDO instance.
 * ─────────────────────────────────────────────────────────────
 */

// ── Database credentials ─────────────────────────────────────
// Change these to match your local MySQL / XAMPP / WAMP setup.
define('DB_HOST', 'localhost');
define('DB_NAME', 'password_manager');
define('DB_USER', 'root');          // change if needed
define('DB_PASS', '');              // change if needed
define('DB_CHARSET', 'utf8mb4');

// ── AES encryption key ───────────────────────────────────────
// In production: store this in an environment variable,
// NOT hardcoded. 32 chars = 256-bit key for AES-256.
define('AES_KEY', getenv('AES_KEY'));

// ── Build DSN and create PDO instance ────────────────────────
$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    DB_HOST, DB_NAME, DB_CHARSET
);

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw on error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // return arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared stmts
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $pdoOptions);
} catch (PDOException $e) {
    // Never expose DB errors to the browser in production.
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database connection failed.']));
}
