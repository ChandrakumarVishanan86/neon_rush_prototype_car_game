// NEON RUSH - track select: unlock a track with credits, then the Race button appears.
(function () {
  'use strict';
  const base = document.querySelector('meta[name="app-base"]')?.content || '';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const status = document.getElementById('track-status');
  const creditsEl = document.getElementById('credits');

  document.querySelectorAll('[data-unlock]').forEach(btn => {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      try {
        const res = await fetch(base + '/api/tracks/unlock.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
          body: JSON.stringify({ track: btn.dataset.unlock, csrf_token: csrf }),
        });
        const json = await res.json();
        if (json.ok) {
          // Reload so the server re-renders the card with its Race link and the new balance
          window.location.reload();
          return;
        }
        status.textContent = json.error || 'Could not unlock.';
        status.style.color = 'var(--danger)';
      } catch (_) {
        status.textContent = 'Network error. Nothing was unlocked.';
        status.style.color = 'var(--danger)';
      }
      btn.disabled = false;
    });
  });
})();
