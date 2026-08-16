<?php
/**
 * api/stats.php
 * ─────────────────────────────────────────────────────────────
 * Returns aggregate statistics for the logged-in user's vault.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config.php';

if (!currentUserId()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$userId = currentUserId();

// ── Total count ───────────────────────────────────────────────
$stmtTotal = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM password_entries WHERE user_id = ?');
mysqli_stmt_bind_param($stmtTotal, 'i', $userId);
mysqli_stmt_execute($stmtTotal);
$resultTotal = mysqli_stmt_get_result($stmtTotal);
$total = (int) mysqli_fetch_assoc($resultTotal)['total'];
mysqli_stmt_close($stmtTotal);

// ── Weak passwords ───────────────────────────────────────────
$stmtWeak = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM password_entries WHERE user_id = ? AND strength_score <= 1');
mysqli_stmt_bind_param($stmtWeak, 'i', $userId);
mysqli_stmt_execute($stmtWeak);
$resultWeak = mysqli_stmt_get_result($stmtWeak);
$weak = (int) mysqli_fetch_assoc($resultWeak)['cnt'];
mysqli_stmt_close($stmtWeak);

// ── Strong passwords ─────────────────────────────────────────
$stmtStrong = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM password_entries WHERE user_id = ? AND strength_score >= 3');
mysqli_stmt_bind_param($stmtStrong, 'i', $userId);
mysqli_stmt_execute($stmtStrong);
$resultStrong = mysqli_stmt_get_result($stmtStrong);
$strong = (int) mysqli_fetch_assoc($resultStrong)['cnt'];
mysqli_stmt_close($stmtStrong);

// ── Per-category breakdown ────────────────────────────────────
$stmtCat = mysqli_prepare($conn, 'SELECT category, COUNT(*) AS cnt FROM password_entries WHERE user_id = ? GROUP BY category ORDER BY cnt DESC');
mysqli_stmt_bind_param($stmtCat, 'i', $userId);
mysqli_stmt_execute($stmtCat);
$resultCat = mysqli_stmt_get_result($stmtCat);
$categories = [];
while ($row = mysqli_fetch_assoc($resultCat)) {
    $categories[$row['category']] = (int) $row['cnt'];
}
mysqli_stmt_close($stmtCat);

echo json_encode([
    'success'    => true,
    'total'      => $total,
    'weak'       => $weak,
    'strong'     => $strong,
    'categories' => $categories,
]);