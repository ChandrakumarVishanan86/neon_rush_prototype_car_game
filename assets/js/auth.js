/* NEON RUSH - login / registration client logic.
 * Talks to api/auth/*.php. Never stores passwords; sends the CSRF token from <meta>. */
(function () {
  'use strict';

  const base = document.querySelector('meta[name="app-base"]')?.content || '';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  function toast(message, type = 'info') {
    let stack = document.querySelector('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    const el = document.createElement('div');
    el.className = 'toast toast--' + type;
    el.textContent = message;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  }

  function clearErrors(form) {
    form.querySelectorAll('.field').forEach(f => {
      f.classList.remove('has-error');
      const err = f.querySelector('.error');
      if (err) err.textContent = '';
    });
  }

  function showFieldErrors(form, fields) {
    Object.entries(fields || {}).forEach(([name, msg]) => {
      const input = form.querySelector(`[name="${name}"]`);
      if (!input) return;
      const field = input.closest('.field');
      field.classList.add('has-error');
      field.querySelector('.error').textContent = msg;
    });
  }

  async function post(endpoint, payload) {
    const res = await fetch(base + '/api/auth/' + endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ ...payload, csrf_token: csrf }),
    });
    let data = {};
    try { data = await res.json(); } catch (_) { /* non-JSON response */ }
    return { ok: res.ok && data.ok, data };
  }

  // Show/hide password buttons
  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('input');
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'HIDE' : 'SHOW';
    });
  });

  // Tabs (login <-> register) with a short transition
  document.querySelectorAll('.tabs button').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.target;
      document.querySelectorAll('.tabs button').forEach(b => b.classList.toggle('active', b === btn));
      document.querySelectorAll('.auth-form').forEach(f => {
        f.hidden = f.id !== target;
      });
    });
  });

  // Login
  const loginForm = document.getElementById('login-form');
  if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearErrors(loginForm);
      const btn = loginForm.querySelector('button[type="submit"]');
      btn.disabled = true;
      const fd = new FormData(loginForm);
      const { ok, data } = await post('login.php', {
        identity: fd.get('identity'),
        password: fd.get('password'),
        remember: fd.get('remember') === 'on',
      });
      if (ok) {
        toast('Welcome back, racer.', 'ok');
        setTimeout(() => { window.location.href = base + '/' + (data.redirect || 'dashboard.php'); }, 500);
      } else {
        showFieldErrors(loginForm, data.fields);
        toast(data.error || 'Login failed.', 'error');
        btn.disabled = false;
      }
    });
  }

  // Register
  const regForm = document.getElementById('register-form');
  if (regForm) {
    regForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearErrors(regForm);
      const btn = regForm.querySelector('button[type="submit"]');
      btn.disabled = true;
      const fd = new FormData(regForm);
      const { ok, data } = await post('register.php', {
        full_name: fd.get('full_name'),
        username: fd.get('username'),
        email: fd.get('email'),
        password: fd.get('password'),
        confirm_password: fd.get('confirm_password'),
      });
      if (ok) {
        toast(data.message || 'Account created.', 'ok');
        regForm.reset();
        document.querySelector('.tabs button[data-target="login-form"]').click();
      } else {
        showFieldErrors(regForm, data.fields);
        toast(data.error || 'Registration failed.', 'error');
      }
      btn.disabled = false;
    });
  }

  // Forgot password: no mail server is configured in this build, so say so plainly.
  document.querySelectorAll('[data-forgot]').forEach(btn => {
    btn.addEventListener('click', () => {
      toast('Password reset email is not set up on this install. Ask the admin to reset it.', 'info');
    });
  });

  // Logout buttons (any page)
  document.querySelectorAll('[data-logout]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const { data } = await post('logout.php', {});
      window.location.href = base + '/' + (data.redirect || 'login.php');
    });
  });
})();
