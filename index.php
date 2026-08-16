<?php
/**
 * index.php — Front Controller
 * Redirects to login or dashboard depending on session state.
 */
require_once __DIR__ . '/includes/auth.php';

if (currentUserId()) {
    header('Location: pages/dashboard.php');
} else {
    header('Location: pages/login.php');
}
exit;