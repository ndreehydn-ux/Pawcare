/**
 * auth.js — PawCare Authentication JS
 */

(function () {
  'use strict';

  // ── Password toggle ────────────────────────────────
  function initPasswordToggle() {
    const toggleBtns = document.querySelectorAll('.pw-toggle');
    toggleBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const input = btn.previousElementSibling || btn.closest('.auth-input-wrap').querySelector('input');
        if (!input) return;
        const isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        btn.textContent = isVisible ? '👁️' : '🙈';
        btn.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
      });
    });
  }

  // ── Real-time validation ───────────────────────────
  function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }

  function validatePassword(pw) {
    return pw.length >= 8;
  }

  function showFieldError(input, message) {
    clearFieldError(input);
    const err = document.createElement('span');
    err.className = 'field-error';
    err.textContent = message;
    input.parentElement.appendChild(err);
    input.classList.add('input-error');
  }

  function clearFieldError(input) {
    const existing = input.parentElement.querySelector('.field-error');
    if (existing) existing.remove();
    input.classList.remove('input-error');
  }

  function showFieldSuccess(input) {
    clearFieldError(input);
    input.classList.add('input-success');
  }

  function initFieldValidation() {
    const emailInputs = document.querySelectorAll('input[type="email"]');
    const pwInputs    = document.querySelectorAll('input[type="password"]');
    const nameInputs  = document.querySelectorAll('input[name="name"], input[name="full_name"]');

    emailInputs.forEach(input => {
      input.addEventListener('blur', () => {
        if (!input.value) {
          showFieldError(input, 'Email wajib diisi.');
        } else if (!validateEmail(input.value)) {
          showFieldError(input, 'Format email tidak valid.');
        } else {
          showFieldSuccess(input);
        }
      });
      input.addEventListener('input', () => clearFieldError(input));
    });

    pwInputs.forEach(input => {
      input.addEventListener('blur', () => {
        if (!input.value) {
          showFieldError(input, 'Password wajib diisi.');
        } else if (!validatePassword(input.value)) {
          showFieldError(input, 'Password minimal 8 karakter.');
        } else {
          showFieldSuccess(input);
        }
      });
      input.addEventListener('input', () => clearFieldError(input));
    });

    nameInputs.forEach(input => {
      input.addEventListener('blur', () => {
        if (!input.value.trim()) {
          showFieldError(input, 'Nama wajib diisi.');
        } else if (input.value.trim().length < 2) {
          showFieldError(input, 'Nama minimal 2 karakter.');
        } else {
          showFieldSuccess(input);
        }
      });
      input.addEventListener('input', () => clearFieldError(input));
    });
  }

  // ── Password strength meter ────────────────────────
  function initPasswordStrength() {
    const pwInput = document.querySelector('#signup-password, input[name="password"]');
    const meter   = document.querySelector('.pw-strength-meter');
    if (!pwInput || !meter) return;

    pwInput.addEventListener('input', () => {
      const val = pwInput.value;
      let score = 0;
      if (val.length >= 8) score++;
      if (/[A-Z]/.test(val)) score++;
      if (/[0-9]/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      const labels  = ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'];
      const classes = ['', 'weak', 'fair', 'strong', 'very-strong'];
      const colors  = ['', '#ef4444', '#f59e0b', '#22c55e', '#16a34a'];

      meter.style.display = val ? 'flex' : 'none';
      meter.querySelector('.pw-strength-bar').style.width  = (score / 4 * 100) + '%';
      meter.querySelector('.pw-strength-bar').style.background = colors[score];
      meter.querySelector('.pw-strength-label').textContent = labels[score];
      meter.querySelector('.pw-strength-label').style.color = colors[score];
    });
  }

  // ── Confirm password match ─────────────────────────
  function initConfirmPassword() {
    const pw1 = document.querySelector('input[name="password"]');
    const pw2 = document.querySelector('input[name="confirm_password"]');
    if (!pw1 || !pw2) return;

    pw2.addEventListener('blur', () => {
      if (pw2.value && pw2.value !== pw1.value) {
        showFieldError(pw2, 'Password tidak cocok.');
      } else if (pw2.value) {
        showFieldSuccess(pw2);
      }
    });
  }

  // ── Login form submit ──────────────────────────────
  function initLoginForm() {
    const form = document.getElementById('loginForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
      const email = form.querySelector('input[type="email"]');
      const pw    = form.querySelector('input[type="password"]');
      let valid   = true;

      if (!email.value || !validateEmail(email.value)) {
        showFieldError(email, 'Masukkan email yang valid.');
        valid = false;
      }

      if (!pw.value) {
        showFieldError(pw, 'Password wajib diisi.');
        valid = false;
      }

      if (!valid) {
        e.preventDefault();
        shakeForm(form);
      } else {
        setLoadingState(form.querySelector('.auth-submit-btn'), true);
      }
    });
  }

  // ── Signup form submit ─────────────────────────────
  function initSignupForm() {
    const form = document.getElementById('signupForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
      const name = form.querySelector('input[name="name"]');
      const email = form.querySelector('input[type="email"]');
      const pw    = form.querySelector('input[name="password"]');
      const pw2   = form.querySelector('input[name="confirm_password"]');
      let valid   = true;

      if (!name || !name.value.trim()) { showFieldError(name, 'Nama wajib diisi.'); valid = false; }
      if (!email.value || !validateEmail(email.value)) { showFieldError(email, 'Email tidak valid.'); valid = false; }
      if (!pw.value || !validatePassword(pw.value)) { showFieldError(pw, 'Password minimal 8 karakter.'); valid = false; }
      if (pw2 && pw2.value !== pw.value) { showFieldError(pw2, 'Password tidak cocok.'); valid = false; }

      if (!valid) {
        e.preventDefault();
        shakeForm(form);
      } else {
        setLoadingState(form.querySelector('.auth-submit-btn'), true);
      }
    });
  }

  // ── Forgot password ────────────────────────────────
  function initForgotForm() {
    const form = document.getElementById('forgotForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
      const email = form.querySelector('input[type="email"]');
      if (!email.value || !validateEmail(email.value)) {
        e.preventDefault();
        showFieldError(email, 'Masukkan email yang valid.');
        shakeForm(form);
      } else {
        setLoadingState(form.querySelector('.auth-submit-btn'), true);
      }
    });
  }

  // ── Helpers ───────────────────────────────────────
  function shakeForm(form) {
    form.classList.add('shake');
    setTimeout(() => form.classList.remove('shake'), 500);
  }

  function setLoadingState(btn, loading) {
    if (!btn) return;
    if (loading) {
      btn.dataset.originalText = btn.textContent;
      btn.textContent = 'Loading...';
      btn.disabled = true;
    } else {
      btn.textContent = btn.dataset.originalText || 'Submit';
      btn.disabled = false;
    }
  }

  // ── Remember me (localStorage) ─────────────────────
  function initRememberMe() {
    const checkbox = document.getElementById('rememberMe');
    const emailInput = document.querySelector('input[type="email"]');
    if (!checkbox || !emailInput) return;

    // Pre-fill saved email
    const saved = localStorage.getItem('pawcare_saved_email');
    if (saved) {
      emailInput.value = saved;
      checkbox.checked = true;
    }

    document.getElementById('loginForm')?.addEventListener('submit', () => {
      if (checkbox.checked) {
        localStorage.setItem('pawcare_saved_email', emailInput.value);
      } else {
        localStorage.removeItem('pawcare_saved_email');
      }
    });
  }

  // ── Social auth buttons (placeholder) ─────────────
  function initSocialAuth() {
    const googleBtn = document.querySelector('.social-auth-btn[data-provider="google"]');
    if (googleBtn) {
      googleBtn.addEventListener('click', () => {
        // Placeholder — in production, redirect to Google OAuth
        showToast('Google login belum tersedia.', 'info');
      });
    }
  }

  // ── Toast notification ─────────────────────────────
  function showToast(message, type = 'info') {
    // Delegate to global showToast if available
    if (typeof window.showToast === 'function') {
      window.showToast(message, type);
      return;
    }
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    toast.style.cssText = `position:fixed;bottom:90px;left:50%;transform:translateX(-50%);background:#333;color:#fff;padding:12px 20px;border-radius:12px;font-size:13px;z-index:9999;`;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
  }

  // ── Init ──────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggle();
    initFieldValidation();
    initPasswordStrength();
    initConfirmPassword();
    initLoginForm();
    initSignupForm();
    initForgotForm();
    initRememberMe();
    initSocialAuth();
  });

})();