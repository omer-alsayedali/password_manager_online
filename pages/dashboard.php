<?php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com;");
/**
 * pages/dashboard.php
 * Main authenticated dashboard – lists all saved passwords.
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();   // Redirect to login if not authenticated

$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard — PassVault</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com;">
</head>
<body>

<!-- ══════════════════════════════════════════════════════════
     DASHBOARD LAYOUT
     ══════════════════════════════════════════════════════════ -->
<div class="dashboard">

  <!-- ── Sidebar ──────────────────────────────────────────── -->
  <aside class="sidebar">
    <div class="logo">
      <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      <h1>PassVault</h1>
    </div>

    <nav>
      <a href="dashboard.php" class="active">
        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
          <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
        </svg>
        Dashboard
      </a>
      <a href="#" onclick="openAddModal(); return false;">
        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
        Add Password
      </a>
      <a href="#" onclick="openGeneratorModal(); return false;">
        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
        </svg>
        Generator
      </a>

      <a href="profile.php">
  <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
    <circle cx="12" cy="7" r="4"/>
  </svg>
  Profile
</a>
    </nav>

    <!-- Logged-in user info + logout -->
    <div class="user-info">
      <div class="name"><?= $username ?></div>
      <div class="email"><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES) ?></div>
      <button class="btn btn-ghost btn-sm logout-btn" onclick="logout()">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        Sign Out
      </button>
    </div>
  </aside>

  <!-- ── Main Area ─────────────────────────────────────────── -->
  <div class="main">

    <!-- Top bar with search -->
    <header class="topbar">
      <h2>My Passwords</h2>

      <div class="search-bar">
        <svg class="search-icon" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input id="search-input" type="search" placeholder="Search passwords…"/>
      </div>

      <button class="btn btn-primary btn-sm" onclick="openAddModal()">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Add Password
      </button>
    </header>

    <!-- Content -->
    <div class="content">

      <!-- Stat cards -->
      <div class="stats-grid">
        <div class="stat-card accent">
          <div class="label">Total Saved</div>
          <div class="value" id="stat-total">—</div>
        </div>
        <div class="stat-card">
          <div class="label">Weak Passwords</div>
          <div class="value" id="stat-weak" style="color:var(--danger);">—</div>
        </div>
        <div class="stat-card">
          <div class="label">Strong Passwords</div>
          <div class="value" id="stat-strong" style="color:var(--success);">—</div>
        </div>
      </div>

      <!-- Filter + list -->
      <div class="section-header">
        <h3>All Entries</h3>
        <div class="filter-bar">
          <select id="category-filter">
            <option value="">All Categories</option>
          </select>
          <button class="btn btn-ghost btn-sm" onclick="openGeneratorModal()">
            🔑 Generator
          </button>
        </div>
      </div>

      <!-- Password entry cards rendered by JS -->
      <div id="entries-grid" class="entries-grid">
        <div class="empty-state">
          <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <p>Loading…</p>
        </div>
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /dashboard -->

<!-- Toast container -->
<div id="toast-container"></div>

<!-- ══════════════════════════════════════════════════════════
     MODALS
     ══════════════════════════════════════════════════════════ -->

<!-- ── Add / Edit Entry Modal ──────────────────────────────── -->
<div id="entry-modal" class="modal-overlay">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-title">Add Password</h3>
      <button class="modal-close" onclick="closeModal('entry-modal')">&times;</button>
    </div>

    <form id="entry-form" onsubmit="event.preventDefault(); saveEntry();">
      <input type="hidden" id="entry-id"/>

      <div class="form-group">
        <label for="field-site-name">Site / App Name *</label>
        <input id="field-site-name" type="text" placeholder="e.g. GitHub" required/>
      </div>

      <div class="form-group">
        <label for="field-site-url">URL (optional)</label>
        <input id="field-site-url" type="url" placeholder="https://github.com"/>
      </div>

      <div class="form-group">
        <label for="field-username">Username / Email</label>
        <input id="field-username" type="text" placeholder="your login name"/>
      </div>

      <div class="form-group">
        <label for="field-password">Password <span style="color:var(--text-muted);font-weight:400;">(leave blank to keep existing)</span></label>
        <div class="input-group">
          <input id="field-password" type="password" placeholder="Enter or generate a password"/>
          <button type="button" class="toggle-btn" onclick="
            const i=document.getElementById('field-password');
            i.type=i.type==='password'?'text':'password';">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>
        <!-- Strength meter for entry form -->
        <div class="strength-meter" id="add-strength-meter" style="margin-top:.4rem;">
          <div class="strength-bars">
            <div class="strength-bar"></div><div class="strength-bar"></div>
            <div class="strength-bar"></div><div class="strength-bar"></div>
            <div class="strength-bar"></div>
          </div>
          <div class="strength-label"></div>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" style="margin-top:.5rem;"
                onclick="openGeneratorModal()">
          🔑 Use Generator
        </button>
      </div>

      <div class="form-group">
        <label for="field-category">Category</label>
        <select id="field-category">
          <option>General</option>
          <option>Social</option>
          <option>Work</option>
          <option>Banking</option>
          <option>Shopping</option>
          <option>Entertainment</option>
          <option>Other</option>
        </select>
      </div>

      <div class="form-group">
        <label for="field-notes">Notes (optional)</label>
        <textarea id="field-notes" placeholder="Any extra information…"></textarea>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('entry-modal')">Cancel</button>
        <button id="save-entry-btn" type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- ── Delete Confirm Modal ─────────────────────────────────── -->
<div id="delete-modal" class="modal-overlay">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header">
      <h3>Delete Entry</h3>
      <button class="modal-close" onclick="closeModal('delete-modal')">&times;</button>
    </div>
    <p style="color:var(--text-muted);font-size:.9rem;">
      Are you sure you want to delete
      <strong id="delete-site-name" style="color:var(--text);"></strong>?
      This action cannot be undone.
    </p>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('delete-modal')">Cancel</button>
      <button id="confirm-delete-btn" class="btn btn-danger">Delete</button>
    </div>
  </div>
</div>

<!-- ── Reveal Password Modal ────────────────────────────────── -->
<div id="reveal-modal" class="modal-overlay">
  <div class="modal" style="max-width:400px;">
    <div class="modal-header">
      <h3>Password</h3>
      <button class="modal-close" onclick="closeModal('reveal-modal')">&times;</button>
    </div>
    <div class="reveal-box">
      <span id="revealed-password" style="word-break:break-all;"></span>
      <button id="copy-revealed-btn" class="btn btn-ghost btn-icon btn-sm" title="Copy">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
        </svg>
      </button>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('reveal-modal')">Close</button>
    </div>
  </div>
</div>

<!-- ── Password Generator Modal ─────────────────────────────── -->
<div id="generator-modal" class="modal-overlay">
  <div class="modal" style="max-width:440px;">
    <div class="modal-header">
      <h3>🔑 Password Generator</h3>
      <button class="modal-close" onclick="closeModal('generator-modal')">&times;</button>
    </div>

    <!-- Generated output -->
    <div class="generator-output">
      <span id="gen-output" style="word-break:break-all;">Click generate…</span>
      <button class="btn btn-ghost btn-icon btn-sm" title="Copy"
              onclick="copyToClipboard(document.getElementById('gen-output').textContent)">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
        </svg>
      </button>
    </div>

    <div class="generator-options">
      <!-- Length slider -->
      <div class="range-row">
        <label for="gen-length" style="flex-shrink:0;font-size:.875rem;">Length</label>
        <input id="gen-length" type="range" min="8" max="64" value="16"/>
        <span class="range-val" id="gen-length-val">16</span>
      </div>

      <label><input id="gen-upper"   type="checkbox" checked/> Uppercase (A–Z)</label>
      <label><input id="gen-lower"   type="checkbox" checked/> Lowercase (a–z)</label>
      <label><input id="gen-digits"  type="checkbox" checked/> Numbers (0–9)</label>
      <label><input id="gen-symbols" type="checkbox" checked/> Symbols (!@#…)</label>
    </div>

    <div class="modal-footer" style="margin-top:1.25rem;">
      <button class="btn btn-ghost" onclick="refreshGenerator()">
        ↺ Regenerate
      </button>
      <button class="btn btn-primary" onclick="useGeneratedPassword()">
        Use this Password
      </button>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="../assets/js/app.js"></script>
</body>
</html>
