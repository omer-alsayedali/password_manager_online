<?php
/**
 * api/auth.php  (COMPLETE VERSION)
 * ─────────────────────────────────────────────────────────────
 * REST-style JSON endpoint for all authentication actions.
 *
 * POST /api/auth.php
 *   Body (JSON):
 *   { "action": "register",        "username": "…", "email": "…",     "password": "…" }
 *   { "action": "login",           "email": "…",    "password": "…" }
 *   { "action": "logout" }
 *   { "action": "change_password", "current_password": "…", "new_password": "…" }
 * ─────────────────────────────────────────────────────────────
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config.php';

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = trim($body['action'] ?? '');

switch ($action) {

    // ── REGISTER ─────────────────────────────────────────────
    case 'register':
        $username = trim($body['username'] ?? '');
        $email    = trim($body['email']    ?? '');
        $password = $body['password']      ?? '';
        echo json_encode(registerUser($username, $email, $password));
        break;

    // ── LOGIN ─────────────────────────────────────────────────
    case 'login':
        $email    = trim($body['email']    ?? '');
        $password = $body['password']      ?? '';
        $result   = loginUser($email, $password);
        if ($result['success']) {
            $result['username'] = $_SESSION['username'];
        }
        echo json_encode($result);
        break;

    // ── LOGOUT ───────────────────────────────────────────────
    case 'logout':
        logoutUser();
        echo json_encode(['success' => true]);
        break;

    // ── CHANGE PASSWORD ──────────────────────────────────────
    case 'change_password':
        // Must be logged in
        if (!currentUserId()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
            break;
        }

        $currentPwd = $body['current_password'] ?? '';
        $newPwd     = $body['new_password']     ?? '';

        if (strlen($newPwd) < 8) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters.']);
            break;
        }

        // Verify current password against stored hash
       // Verify current password against stored hash
$stmt = mysqli_prepare($conn, 'SELECT password_hash FROM users WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', currentUserId());
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row || !password_verify($currentPwd, $row['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
    break;
}

// Hash and save new password (bcrypt cost 12)
$newHash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = mysqli_prepare($conn, 'UPDATE users SET password_hash = ? WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'si', $newHash, currentUserId());
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
