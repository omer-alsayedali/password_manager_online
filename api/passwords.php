<?php

/**
 * api/passwords.php
 * ─────────────────────────────────────────────────────────────
 * JSON API for password-entry CRUD operations.
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/crypto.php';

if (!currentUserId()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$userId = currentUserId();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET: list entries ─────────────────────────────────────────
if ($method === 'GET') {
    $search   = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');

    $sql    = 'SELECT id, site_name, site_url, username_field, category,
                      strength_score, created_at, updated_at
               FROM password_entries
               WHERE user_id = ?';
    $params = [$userId];
    $types  = 'i';

    if ($search !== '') {
        $sql     .= ' AND (site_name LIKE ? OR username_field LIKE ? OR notes LIKE ?)';
        $like     = "%{$search}%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types   .= 'sss';
    }

    if ($category !== '' && $category !== 'All') {
        $sql     .= ' AND category = ?';
        $params[] = $category;
        $types   .= 's';
    }

    $sql .= ' ORDER BY site_name ASC';

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $entries = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $entries[] = $row;
    }
    mysqli_stmt_close($stmt);

    // Category list
    $catStmt = mysqli_prepare($conn, 'SELECT DISTINCT category FROM password_entries WHERE user_id = ? ORDER BY category');
    mysqli_stmt_bind_param($catStmt, 'i', $userId);
    mysqli_stmt_execute($catStmt);
    $catResult = mysqli_stmt_get_result($catStmt);
    $categories = [];
    while ($row = mysqli_fetch_assoc($catResult)) {
        $categories[] = $row['category'];
    }
    mysqli_stmt_close($catStmt);

    echo json_encode([
        'success'    => true,
        'entries'    => $entries,
        'categories' => $categories,
    ]);
    exit;
}

// ── POST: mutating actions ────────────────────────────────────
if ($method === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = trim($body['action'] ?? '');

    switch ($action) {

        // ── ADD ──────────────────────────────────────────────
        case 'add':
            $siteName  = trim($body['site_name']      ?? '');
            $siteUrl   = trim($body['site_url']       ?? '');
            $uField    = trim($body['username_field'] ?? '');
            $plainPwd  = $body['password']            ?? '';
            $notes     = trim($body['notes']          ?? '');
            $category  = trim($body['category']       ?? 'General');
            $strength  = (int)($body['strength_score'] ?? 0);

            if ($siteName === '' || $plainPwd === '') {
                echo json_encode(['success' => false, 'message' => 'Site name and password are required.']);
                exit;
            }

            ['ciphertext' => $cipher, 'iv' => $iv] = encryptPassword($plainPwd);

            $stmt = mysqli_prepare($conn,
                'INSERT INTO password_entries
                    (user_id, site_name, site_url, username_field,
                     encrypted_password, iv, notes, category, strength_score)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'isssssssi',
                $userId, $siteName, $siteUrl, $uField,
                $cipher, $iv, $notes, $category, $strength
            );
            mysqli_stmt_execute($stmt);
            $newId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            echo json_encode(['success' => true, 'id' => $newId]);
            break;

            // ── EDIT ─────────────────────────────────────────────
        case 'edit':
            $id       = (int)($body['id'] ?? 0);
            $siteName = trim($body['site_name']      ?? '');
            $siteUrl  = trim($body['site_url']       ?? '');
            $uField   = trim($body['username_field'] ?? '');
            $plainPwd = $body['password']            ?? '';
            $notes    = trim($body['notes']          ?? '');
            $category = trim($body['category']       ?? 'General');
            $strength = (int)($body['strength_score'] ?? 0);

            if ($id <= 0 || $siteName === '') {
                echo json_encode(['success' => false, 'message' => 'Invalid data.']);
                exit;
            }

            // Verify ownership
            $check = mysqli_prepare($conn, 'SELECT id FROM password_entries WHERE id = ? AND user_id = ?');
            mysqli_stmt_bind_param($check, 'ii', $id, $userId);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            if (mysqli_stmt_num_rows($check) === 0) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden.']);
                exit;
            }
            mysqli_stmt_close($check);

            if ($plainPwd !== '') {
                ['ciphertext' => $cipher, 'iv' => $iv] = encryptPassword($plainPwd);
                $stmt = mysqli_prepare($conn,
                    'UPDATE password_entries
                     SET site_name=?, site_url=?, username_field=?,
                         encrypted_password=?, iv=?, notes=?, category=?, strength_score=?
                     WHERE id=? AND user_id=?'
                );
                mysqli_stmt_bind_param($stmt, 'sssssssiii',
                    $siteName, $siteUrl, $uField,
                    $cipher, $iv, $notes, $category, $strength,
                    $id, $userId
                );
            } else {
                $stmt = mysqli_prepare($conn,
                    'UPDATE password_entries
                     SET site_name=?, site_url=?, username_field=?,
                         notes=?, category=?, strength_score=?
                     WHERE id=? AND user_id=?'
                );
                mysqli_stmt_bind_param($stmt, 'sssssiii',
                    $siteName, $siteUrl, $uField,
                    $notes, $category, $strength,
                    $id, $userId
                );
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            echo json_encode(['success' => true]);
            break;

        // ── DELETE ───────────────────────────────────────────
        case 'delete':
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid id.']);
                exit;
            }

            $stmt = mysqli_prepare($conn, 'DELETE FROM password_entries WHERE id = ? AND user_id = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $id, $userId);
            mysqli_stmt_execute($stmt);
            $affected = mysqli_affected_rows($conn);
            mysqli_stmt_close($stmt);

            echo json_encode(['success' => $affected > 0]);
            break;

        // ── REVEAL ───────────────────────────────────────────
        case 'reveal':
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid id.']);
                exit;
            }

            $stmt = mysqli_prepare($conn, 'SELECT encrypted_password, iv FROM password_entries WHERE id = ? AND user_id = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $id, $userId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$row) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Not found.']);
                exit;
            }

            $plain = decryptPassword($row['encrypted_password'], $row['iv']);
            echo json_encode(['success' => true, 'password' => $plain]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);