/**
 * assets/js/app.js
 * ─────────────────────────────────────────────────────────────
 * Dashboard logic:
 *   - Load and render password entries
 *   - Add / Edit / Delete entries (via Fetch API)
 *   - Reveal / Copy passwords
 *   - Password generator
 *   - Password strength meter
 *   - Toast notifications
 * ─────────────────────────────────────────────────────────────
 */

'use strict';
const BASE_URL = '/password_manager';

/* ── Helpers ──────────────────────────────────────────────── */

/**
 * Show a brief toast notification.
 * @param {string} message
 * @param {'success'|'error'} type
 */
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `
    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20">
      ${type === 'success'
        ? '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>'
        : '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>'}
    </svg>
    <span>${message}</span>`;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 3500);
}

/**
 * Copy text to the clipboard and show a toast.
 * @param {string} text
 */
function copyToClipboard(text) {
  navigator.clipboard.writeText(text)
    .then(() => showToast('Copied to clipboard!'))
    .catch(() => showToast('Copy failed.', 'error'));
}

/* ── Password Strength ────────────────────────────────────── */

const STRENGTH_LABELS = ['Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
const STRENGTH_COLORS = ['#ef4444', '#f97316', '#eab308', '#22c55e', '#16a34a'];

/**
 * Score a password from 0 (very weak) to 4 (very strong).
 * Simple heuristic:
 *   +1 length ≥ 8
 *   +1 length ≥ 14
 *   +1 has uppercase + lowercase
 *   +1 has digits
 *   +1 has special chars
 * Score capped to 0–4.
 */
function scorePassword(password) {
  if (!password) return 0;
  let score = 0;
  if (password.length >= 8)  score++;
  if (password.length >= 14) score++;
  if (/[A-Z]/.test(password) && /[a-z]/.test(password)) score++;
  if (/\d/.test(password))   score++;
  if (/[^A-Za-z0-9]/.test(password)) score++;
  return Math.min(score, 4);
}

/**
 * Update the visual strength meter inside a given container.
 * @param {HTMLElement} container  Element holding .strength-bars and .strength-label
 * @param {string}      password
 * @returns {number} score 0-4
 */
function updateStrengthMeter(container, password) {
  const bars  = container.querySelectorAll('.strength-bar');
  const label = container.querySelector('.strength-label');
  const score = scorePassword(password);

  bars.forEach((bar, i) => {
    bar.style.background = i <= score ? STRENGTH_COLORS[score] : 'var(--border)';
  });

  if (label) {
    label.textContent = password ? STRENGTH_LABELS[score] : '';
    label.style.color = STRENGTH_COLORS[score];
  }

  return score;
}

/* ── Password Generator ────────────────────────────────────── */

const CHAR_SETS = {
  uppercase: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
  lowercase: 'abcdefghijklmnopqrstuvwxyz',
  digits:    '0123456789',
  symbols:   '!@#$%^&*()-_=+[]{}|;:,.<>?',
};

/**
 * Generate a random password using the Web Crypto API
 * (cryptographically random).
 */
function generatePassword(length = 16, options = {}) {
  const { uppercase = true, lowercase = true, digits = true, symbols = true } = options;

  let charset = '';
  if (uppercase) charset += CHAR_SETS.uppercase;
  if (lowercase) charset += CHAR_SETS.lowercase;
  if (digits)    charset += CHAR_SETS.digits;
  if (symbols)   charset += CHAR_SETS.symbols;

  if (!charset) return '';

  // Use crypto.getRandomValues for security
  const array = new Uint32Array(length);
  crypto.getRandomValues(array);
  return Array.from(array).map(n => charset[n % charset.length]).join('');
}

/* ── API calls ─────────────────────────────────────────────── */

/**
 * Generic JSON fetch wrapper.
 */
async function apiFetch(url, options = {}) {
  const response = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    ...options,
  });
  return response.json();
}

/* ── Entry Rendering ───────────────────────────────────────── */

const STRENGTH_BADGE_TEXT = ['Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];

function strengthBadge(score) {
  return `<span class="strength-badge s${score}">${STRENGTH_BADGE_TEXT[score]}</span>`;
}

/**
 * Build the HTML for a single password-entry card.
 */
function buildEntryCard(entry) {
  const initial = (entry.site_name || '?')[0].toUpperCase();
  const meta    = [entry.username_field, entry.category].filter(Boolean).join(' · ');

  return `
  <div class="entry-card" data-id="${entry.id}">
    <div class="entry-icon">${initial}</div>
    <div class="entry-info">
      <div class="site">${escHtml(entry.site_name)}</div>
      <div class="meta">${escHtml(meta)}</div>
    </div>
    ${strengthBadge(entry.strength_score)}
    <div class="entry-actions">
      <button class="btn btn-ghost btn-icon btn-sm" title="Copy password"
              onclick="handleReveal(${entry.id}, true)">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
        </svg>
      </button>
      <button class="btn btn-ghost btn-icon btn-sm" title="View / Edit"
              onclick="openEditModal(${entry.id})">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
          <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
        </svg>
      </button>
      <button class="btn btn-danger btn-icon btn-sm" title="Delete"
              onclick="confirmDelete(${entry.id}, '${escHtml(entry.site_name)}')">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
          <path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
        </svg>
      </button>
    </div>
  </div>`;
}

/** Escape HTML to prevent XSS */
function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

/* ── Main Dashboard State ──────────────────────────────────── */

let allEntries  = [];  // cached full list
let currentId   = null; // entry being edited

/** Fetch entries from the API and re-render the list & stats. */
async function loadEntries(search = '', category = '') {
  const grid = document.getElementById('entries-grid');
  if (!grid) return;

  const params = new URLSearchParams({ search, category });
  const data = await apiFetch(`${BASE_URL}/api/passwords.php?${params}`);
  if (!data.success) { showToast(data.message, 'error'); return; }

  allEntries = data.entries;
  renderEntries(allEntries);
  renderStats(allEntries);
  populateCategoryFilter(data.categories);
}

function renderEntries(entries) {
  const grid = document.getElementById('entries-grid');
  if (!grid) return;

  if (!entries.length) {
    grid.innerHTML = `
      <div class="empty-state">
        <svg width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
          <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
        <p>No passwords saved yet.<br>Click <strong>+ Add Password</strong> to get started.</p>
      </div>`;
    return;
  }

  grid.innerHTML = entries.map(buildEntryCard).join('');
}

function renderStats(entries) {
  const total     = entries.length;
  const weak      = entries.filter(e => e.strength_score <= 1).length;
  const strong    = entries.filter(e => e.strength_score >= 3).length;

  setText('stat-total',  total);
  setText('stat-weak',   weak);
  setText('stat-strong', strong);
}

function setText(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

function populateCategoryFilter(categories) {
  const sel = document.getElementById('category-filter');
  if (!sel) return;
  const current = sel.value;
  sel.innerHTML = '<option value="">All Categories</option>' +
    categories.map(c => `<option value="${escHtml(c)}">${escHtml(c)}</option>`).join('');
  sel.value = current;
}

/* ── Search & Filter ──────────────────────────────────────── */

function initSearch() {
  const input = document.getElementById('search-input');
  const catSel = document.getElementById('category-filter');
  if (!input) return;

  let debounce;
  input.addEventListener('input', () => {
    clearTimeout(debounce);
    debounce = setTimeout(() => loadEntries(input.value, catSel?.value), 280);
  });

  catSel?.addEventListener('change', () => loadEntries(input.value, catSel.value));
}

/* ── Add / Edit Modal ─────────────────────────────────────── */

function openAddModal() {
  currentId = null;
  document.getElementById('modal-title').textContent = 'Add Password';
  document.getElementById('entry-form').reset();
  document.getElementById('entry-id').value = '';
  // Clear strength meter
  updateStrengthMeter(
    document.getElementById('add-strength-meter'), ''
  );
  openModal('entry-modal');
}

async function openEditModal(id) {
  // Find entry in cache
  const entry = allEntries.find(e => e.id === id);
  if (!entry) { showToast('Entry not found', 'error'); return; }

  currentId = id;
  document.getElementById('modal-title').textContent = 'Edit Password';
  document.getElementById('entry-id').value          = id;
  document.getElementById('field-site-name').value   = entry.site_name  ?? '';
  document.getElementById('field-site-url').value    = entry.site_url   ?? '';
  document.getElementById('field-username').value    = entry.username_field ?? '';
  document.getElementById('field-password').value    = '';  // leave blank unless changing
  document.getElementById('field-notes').value       = entry.notes      ?? '';
  document.getElementById('field-category').value    = entry.category   ?? 'General';

  openModal('entry-modal');
}

async function saveEntry() {
  const id       = document.getElementById('entry-id').value;
  const password = document.getElementById('field-password').value;
  const score    = scorePassword(password);

  const payload = {
    action:         id ? 'edit' : 'add',
    id:             id ? parseInt(id) : undefined,
    site_name:      document.getElementById('field-site-name').value.trim(),
    site_url:       document.getElementById('field-site-url').value.trim(),
    username_field: document.getElementById('field-username').value.trim(),
    password,
    notes:          document.getElementById('field-notes').value.trim(),
    category:       document.getElementById('field-category').value.trim() || 'General',
    strength_score: score,
  };

  const saveBtn = document.getElementById('save-entry-btn');
  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving…';

  const data = await apiFetch(BASE_URL + '/api/passwords.php', {
    method: 'POST',
    body:   JSON.stringify(payload),
  });

  saveBtn.disabled = false;
  saveBtn.textContent = 'Save';

  if (data.success) {
    closeModal('entry-modal');
    showToast(id ? 'Entry updated!' : 'Password saved!');
    loadEntries();
  } else {
    showToast(data.message || 'Save failed.', 'error');
  }
}

/* ── Delete ───────────────────────────────────────────────── */

function confirmDelete(id, siteName) {
  document.getElementById('delete-site-name').textContent = siteName;
  document.getElementById('confirm-delete-btn').onclick = () => deleteEntry(id);
  openModal('delete-modal');
}

async function deleteEntry(id) {
  const data = await apiFetch(BASE_URL + '/api/passwords.php', {
    method: 'POST',
    body:   JSON.stringify({ action: 'delete', id }),
  });

  closeModal('delete-modal');

  if (data.success) {
    showToast('Entry deleted.');
    loadEntries();
  } else {
    showToast('Delete failed.', 'error');
  }
}

/* ── Reveal / Copy ────────────────────────────────────────── */

async function handleReveal(id, copyOnly = false) {
  const data = await apiFetch(BASE_URL + '/api/passwords.php', {
    method: 'POST',
    body:   JSON.stringify({ action: 'reveal', id }),
  });

  if (!data.success) { showToast('Could not decrypt password.', 'error'); return; }

  if (copyOnly) {
    copyToClipboard(data.password);
    return;
  }

  document.getElementById('revealed-password').textContent = data.password;
  document.getElementById('copy-revealed-btn').onclick = () => copyToClipboard(data.password);
  openModal('reveal-modal');
}

/* ── Generator Modal ──────────────────────────────────────── */

function openGeneratorModal() {
  refreshGenerator();
  openModal('generator-modal');
}

function getGeneratorOptions() {
  return {
    length:    parseInt(document.getElementById('gen-length').value) || 16,
    uppercase: document.getElementById('gen-upper').checked,
    lowercase: document.getElementById('gen-lower').checked,
    digits:    document.getElementById('gen-digits').checked,
    symbols:   document.getElementById('gen-symbols').checked,
  };
}

function refreshGenerator() {
  const opts = getGeneratorOptions();
  const pwd  = generatePassword(opts.length, opts);
  document.getElementById('gen-output').textContent = pwd;
  document.getElementById('gen-length-val').textContent = opts.length;
}

function useGeneratedPassword() {
  const pwd = document.getElementById('gen-output').textContent;
  document.getElementById('field-password').value = pwd;
  updateStrengthMeter(document.getElementById('add-strength-meter'), pwd);
  closeModal('generator-modal');
}

/* ── Modal utilities ──────────────────────────────────────── */

function openModal(id) {
  document.getElementById(id)?.classList.add('open');
}

function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
}

// Close modal when clicking the dark overlay
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) overlay.classList.remove('open');
  });
});

/* ── Auth (logout) ────────────────────────────────────────── */

async function logout() {
  if (!confirm('Are you sure you want to sign out?')) return;
  await apiFetch(BASE_URL + '/api/auth.php', {
    method: 'POST',
    body:   JSON.stringify({ action: 'logout' }),
  });
  window.location.href = BASE_URL + '/pages/login.php';
}

/* ── Init ─────────────────────────────────────────────────── */

document.addEventListener('DOMContentLoaded', () => {
  loadEntries();
  initSearch();

  // Password field → live strength meter
  const pwdField = document.getElementById('field-password');
  const meter    = document.getElementById('add-strength-meter');
  if (pwdField && meter) {
    pwdField.addEventListener('input', () =>
      updateStrengthMeter(meter, pwdField.value)
    );
  }

  // Generator controls → live refresh
  ['gen-length','gen-upper','gen-lower','gen-digits','gen-symbols'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', refreshGenerator);
  });
});
