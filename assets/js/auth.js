/**
 * assets/js/auth.js
 * ─────────────────────────────────────────────────────────────
 * Handles login and registration form submissions via fetch,
 * toggling password visibility, and the strength meter on the
 * registration page.
 * ─────────────────────────────────────────────────────────────
 */

'use strict';
const BASE_URL = '/password_manager';

/* ── Password visibility toggle ────────────────────────────── */
document.querySelectorAll('.toggle-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.closest('.input-group').querySelector('input');
    const isText = input.type === 'text';
    input.type = isText ? 'password' : 'text';
    btn.innerHTML = isText
      ? `<svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
           <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
           <circle cx="12" cy="12" r="3"/>
         </svg>`
      : `<svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
           <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
           <line x1="1" y1="1" x2="23" y2="23"/>
         </svg>`;
  });
});

/* ── Show / hide alert box ──────────────────────────────────── */
function showAlert(message, type = 'error') {
  let box = document.getElementById('alert-box');
  if (!box) {
    box = document.createElement('div');
    box.id = 'alert-box';
    const form = document.querySelector('form') || document.querySelector('.auth-card');
    form.prepend(box);
  }
  box.className = `alert alert-${type}`;
  box.textContent = message;
  box.style.display = 'block';
}

/* ── Registration form ──────────────────────────────────────── */
const registerForm = document.getElementById('register-form');
if (registerForm) {
  // Live strength meter for master password
  const pwdInput = registerForm.querySelector('#reg-password');
  const meter    = registerForm.querySelector('#reg-strength-meter');

  if (pwdInput && meter) {
    pwdInput.addEventListener('input', () => {
      updateStrengthMeter(meter, pwdInput.value);
    });
  }

  registerForm.addEventListener('submit', async e => {
    e.preventDefault();
    const submitBtn = registerForm.querySelector('[type=submit]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Creating account…';

    const data = await fetch(BASE_URL + '/api/auth.php',  {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action:   'register',
        username: registerForm.querySelector('#reg-username').value,
        email:    registerForm.querySelector('#reg-email').value,
        password: registerForm.querySelector('#reg-password').value,
      }),
    }).then(r => r.json());

    submitBtn.disabled = false;
    submitBtn.textContent = 'Create Account';

    if (data.success) {
      showAlert('Account created! Redirecting to login…', 'success');
      setTimeout(() => { window.location.href = BASE_URL + '/pages/login.php'; }, 1500);
    } else {
      showAlert(data.message || 'Registration failed.');
    }
  });
}

/* ── Login form ─────────────────────────────────────────────── */
const loginForm = document.getElementById('login-form');
if (loginForm) {
  loginForm.addEventListener('submit', async e => {
    e.preventDefault();
    const submitBtn = loginForm.querySelector('[type=submit]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Signing in…';

    const data = await fetch(BASE_URL + '/api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action:   'login',
        email:    loginForm.querySelector('#login-email').value,
        password: loginForm.querySelector('#login-password').value,
      }),
    }).then(r => r.json());

    submitBtn.disabled = false;
    submitBtn.textContent = 'Sign In';

    if (data.success) {
      window.location.href = BASE_URL + '/pages/dashboard.php';
    } else {
      showAlert(data.message || 'Login failed.');
    }
  });
}

/* ── Reuse strength-meter logic from app.js if available ────── */
/* (auth.js can be loaded standalone on login/register pages) */
if (typeof updateStrengthMeter === 'undefined') {
  const STRENGTH_COLORS = ['#ef4444','#f97316','#eab308','#22c55e','#16a34a'];
  const STRENGTH_LABELS = ['Very Weak','Weak','Fair','Strong','Very Strong'];

  function scorePassword(p) {
    if (!p) return 0;
    let s = 0;
    if (p.length >= 8)  s++;
    if (p.length >= 14) s++;
    if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
    if (/\d/.test(p))   s++;
    if (/[^A-Za-z0-9]/.test(p)) s++;
    return Math.min(s, 4);
  }

  window.updateStrengthMeter = function(container, password) {
    const bars  = container.querySelectorAll('.strength-bar');
    const label = container.querySelector('.strength-label');
    const score = scorePassword(password);
    bars.forEach((b, i) => {
      b.style.background = i <= score ? STRENGTH_COLORS[score] : 'var(--border)';
    });
    if (label) {
      label.textContent = password ? STRENGTH_LABELS[score] : '';
      label.style.color = STRENGTH_COLORS[score];
    }
    return score;
  };
}
