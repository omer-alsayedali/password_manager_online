<?php
/**
 * pages/profile.php
 * User profile page — change master password, view account info.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config.php';
requireLogin();

$userId   = currentUserId();
$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES);

// Fetch user email for display
$stmt = mysqli_prepare($conn, 'SELECT email, created_at FROM users WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$email     = htmlspecialchars($user['email']     ?? '', ENT_QUOTES);
$createdAt = $user['created_at'] ?? 'N/A';

// Helper to render the eye SVG icon inline
function eyeIcon(): string {
    return '<svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Profile — PassVault</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<div class="dashboard">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo">
      <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      <h1>PassVault</h1>
    </div>
    <nav>
      <a href="dashboard.php">
        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
          <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
        </svg>
        Dashboard
      </a>
      <a href="profile.php" class="active">
        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
          <circle cx="12" cy="7" r="4"/>
        </svg>
        Profile
      </a>
    </nav>
    <div class="user-info">
      <div class="name"><?= $username ?></div>
      <div class="email"><?= $email ?></div>
      <button class="btn btn-ghost btn-sm logout-btn" onclick="logout()">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        Sign Out
      </button>
    </div>
  </aside>

  <!-- Main -->
  <div class="main">
    <header class="topbar">
      <h2>Profile &amp; Settings</h2>
    </header>

    <div class="content" style="max-width:560px;">

      <!-- Account Info Card -->
      <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem;">
        <h3 style="margin-bottom:1rem;font-size:1rem;">Account Information</h3>
        <table style="width:100%;border-collapse:collapse;font-size:.9rem;">
          <tr>
            <td style="color:var(--text-muted);padding:.4rem 0;width:130px;">Username</td>
            <td style="font-weight:600;"><?= $username ?></td>
          </tr>
          <tr>
            <td style="color:var(--text-muted);padding:.4rem 0;">Email</td>
            <td><?= $email ?></td>
          </tr>
          <tr>
            <td style="color:var(--text-muted);padding:.4rem 0;">Member since</td>
            <td><?= htmlspecialchars(date('F j, Y', strtotime($createdAt)), ENT_QUOTES) ?></td>
          </tr>
        </table>
      </div>

      <!-- Change Master Password Card -->
      <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;">
        <h3 style="margin-bottom:1rem;font-size:1rem;">Change Master Password</h3>

        <div id="pwd-alert" class="alert" style="display:none;"></div>

        <div class="form-group">
          <label for="current-pwd">Current Password</label>
          <div class="input-group">
            <input id="current-pwd" type="password" placeholder="Your current master password"/>
            <button type="button" class="toggle-btn" onclick="toggleVisibility('current-pwd')">
              <?= eyeIcon() ?>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label for="new-pwd">New Password</label>
          <div class="input-group">
            <input id="new-pwd" type="password" placeholder="Min. 8 characters"/>
            <button type="button" class="toggle-btn" onclick="toggleVisibility('new-pwd')">
              <?= eyeIcon() ?>
            </button>
          </div>
          <!-- Strength meter -->
          <div class="strength-meter" id="profile-strength-meter" style="margin-top:.4rem;">
            <div class="strength-bars">
              <div class="strength-bar"></div><div class="strength-bar"></div>
              <div class="strength-bar"></div><div class="strength-bar"></div>
              <div class="strength-bar"></div>
            </div>
            <div class="strength-label"></div>
          </div>
        </div>

        <div class="form-group">
          <label for="confirm-pwd">Confirm New Password</label>
          <div class="input-group">
            <input id="confirm-pwd" type="password" placeholder="Repeat new password"/>
            <button type="button" class="toggle-btn" onclick="toggleVisibility('confirm-pwd')">
              <?= eyeIcon() ?>
            </button>
          </div>
        </div>

        <button class="btn btn-primary" onclick="changePassword()">
          Update Password
        </button>
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /dashboard -->

<div id="toast-container"></div>

<script src="../assets/js/app.js"></script>
<script>
/* ── Profile-page specific JS ─────────────────────────────── */
function toggleVisibility(inputId) {
  var input = document.getElementById(inputId);
  if (input) input.type = input.type === 'password' ? 'text' : 'password';
}

document.addEventListener('DOMContentLoaded', function() {
  var newPwd = document.getElementById('new-pwd');
  if (newPwd) {
    newPwd.addEventListener('input', function() {
      var meter = document.getElementById('profile-strength-meter');
      if (meter && typeof updateStrengthMeter === 'function') {
        updateStrengthMeter(meter, this.value);
      }
    });
  }
});

async function changePassword() {
  var current  = document.getElementById('current-pwd').value;
  var newPwd   = document.getElementById('new-pwd').value;
  var confirm  = document.getElementById('confirm-pwd').value;
  var alertBox = document.getElementById('pwd-alert');

  if (!current || !newPwd || !confirm) {
    showProfileAlert('All fields are required.', 'error');
    return;
  }
  if (newPwd.length < 8) {
    showProfileAlert('New password must be at least 8 characters.', 'error');
    return;
  }
  if (newPwd !== confirm) {
    showProfileAlert('New passwords do not match.', 'error');
    return;
  }

  try {
    var response = await fetch(BASE_URL + '/api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'change_password', current_password: current, new_password: newPwd })
    });
    var data = await response.json();

    if (data.success) {
      showProfileAlert('Password updated successfully!', 'success');
      document.getElementById('current-pwd').value = '';
      document.getElementById('new-pwd').value = '';
      document.getElementById('confirm-pwd').value = '';
    } else {
      showProfileAlert(data.message || 'Update failed.', 'error');
    }
  } catch (err) {
    showProfileAlert('Network error. Please try again.', 'error');
  }
}

function showProfileAlert(msg, type) {
  var box = document.getElementById('pwd-alert');
  if (!box) return;
  box.className = 'alert alert-' + type;
  box.textContent = msg;
  box.style.display = 'block';
}

async function logout() {
  if (!confirm('Are you sure you want to sign out?')) return;
  await fetch(BASE_URL + '/api/auth.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'logout' })
  });
  window.location.href = BASE_URL + '/pages/login.php';
}
</script>
</body>
</html>