<?php
/**
 * includes/auth.php
 * ─────────────────────────────────────────────────────────────
 * Authentication helpers:
 *   - Session management
 *   - Registration / login logic
 *   - requireLogin() guard used on protected pages
 * ─────────────────────────────────────────────────────────────
 */

// Start session only if one isn't already active.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// ── Guard: redirect to login if user is not authenticated ────
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: /pages/login.php');
        exit;
    }
}

// ── Return the currently-logged-in user id (or null) ─────────
function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

// ── Register a new user ──────────────────────────────────────
// Returns ['success' => true] or ['success' => false, 'message' => '…']
function registerUser(string $username, string $email, string $password): array
{
    global $pdo;

    // Basic validation
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['success' => false, 'message' => 'Username must be 3–50 characters.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid e-mail address.'];
    }
    if (strlen($password) < 8) {
        return ['success' => false, 'message' => 'Master password must be at least 8 characters.'];
    }

    // Check uniqueness
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Username or e-mail already taken.'];
    }

    // Hash password with bcrypt (cost 12)
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)'
    );
    $stmt->execute([$username, $email, $hash]);

    return ['success' => true];
}

// ── Log a user in ────────────────────────────────────────────
function loginUser(string $email, string $password): array
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Use password_verify to safely compare hashes (timing-safe)
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid e-mail or password.'];
    }

    // Regenerate session ID on login to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];

    return ['success' => true];
}

// ── Log the user out ─────────────────────────────────────────
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
