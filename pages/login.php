<?php
/**
 * pages/login.php
 * Login page – redirect to dashboard if already authenticated.
 */
require_once __DIR__ . '/../includes/auth.php';

// Already logged in? Go straight to dashboard.
if (currentUserId()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In — PassVault</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<div class="auth-wrapper">
  <div class="auth-card">

    <!-- Logo -->
    <div class="logo">
      <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      <h1>PassVault</h1>
    </div>

    <h2>Sign in to your account</h2>

    <!-- Alert placeholder -->
    <div id="alert-box" class="alert alert-error" style="display:none;"></div>

    <!-- Login Form -->
    <form id="login-form" autocomplete="on">

      <div class="form-group">
        <label for="login-email">Email address</label>
        <input id="login-email" type="email" placeholder="you@example.com"
               autocomplete="email" required/>
      </div>

      <div class="form-group">
        <label for="login-password">Master Password</label>
        <div class="input-group">
          <input id="login-password" type="password" placeholder="••••••••"
                 autocomplete="current-password" required/>
          <button type="button" class="toggle-btn" aria-label="Toggle password visibility">
            <!-- Eye icon (shown = password hidden) -->
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:.5rem;">
        Sign In
      </button>
    </form>

    <p style="margin-top:1.25rem; text-align:center; font-size:.875rem; color:var(--text-muted);">
      Don't have an account?
      <a href="register.php">Create one</a>
    </p>

  </div>
</div>

<script src="../assets/js/auth.js"></script>
</body>
</html>
