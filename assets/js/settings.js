// NEON RUSH - settings page: live slider labels and saving to the server.
(function () {
  'use strict';
  const base = document.querySelector('meta[name="app-base"]')?.content || '';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const form = document.getElementById('settings-form');
  const status = document.getElementById('settings-status');
  if (!form) return;

  const music = form.elements.music_volume;
  const sfx = form.elements.sfx_volume;
  music.addEventListener('input', () => document.getElementById('music-out').textContent = music.value);
  sfx.addEventListener('input', () => document.getElementById('sfx-out').textContent = sfx.value);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('save-settings');
    btn.disabled = true;
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.csrf_token = csrf;
    try {
      const res = await fetch(base + '/api/players/settings.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload),
      });
      const data = await res.json();
      status.textContent = data.ok ? 'Settings saved.' : (data.error || 'Could not save.');
      status.style.color = data.ok ? 'var(--ok)' : 'var(--danger)';
    } catch (_) {
      status.textContent = 'Network error. Not saved.';
      status.style.color = 'var(--danger)';
    }
    btn.disabled = false;
  });
})();
