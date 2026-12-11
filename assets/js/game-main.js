// NEON RUSH - race page bootstrap. Starts the 3D race, wires HUD buttons,
// and submits the finished race to the server for validation.
import { startRace } from '../../game/core/race.js';
import { sfx } from '../../game/audio/sfx.js';
import { music } from '../../game/audio/music.js';

const $ = (id) => document.getElementById(id);
const base = document.querySelector('meta[name="app-base"]')?.content || '';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const cfg = window.NR_RACE || {};
const hexToInt = (hex) => parseInt(String(hex || '#000000').slice(1), 16);

sfx.setVolume(((cfg.sfxVolume ?? 80) / 100));
music.setVolume(((cfg.musicVolume ?? 70) / 100) * 0.5);
music.startOnGesture();

const hud = {
  lap: $('hud-lap'),
  time: $('hud-time'),
  position: $('hud-pos'),
  speed: $('hud-speed'),
  nitro: $('hud-nitro'),
  countdown: $('hud-countdown'),
  pause: $('pause-menu'),
  touchRoot: $('touch-controls'),
};

// Detect touch devices so the on-screen controls are visible only there
if (matchMedia('(pointer: coarse)').matches) {
  $('touch-controls').classList.add('is-visible');
}

// Quality comes from the player's saved settings; phones default to low unless set otherwise
const quality = cfg.quality || (matchMedia('(pointer: coarse)').matches ? 'low' : 'medium');

// Mode comes from the URL but is whitelisted, so any other value falls back to Quick Race
const MODES = ['quick', 'time_trial', 'practice'];
const requestedMode = new URLSearchParams(location.search).get('mode');
const mode = MODES.includes(requestedMode) ? requestedMode : 'quick';
const modeLabel = { quick: 'Quick Race', time_trial: 'Time Trial', practice: 'Practice' }[mode];
const modeBadge = document.getElementById('hud-mode');
if (modeBadge) modeBadge.textContent = modeLabel;

let race = null;
async function boot() {
  if (race) race.dispose();
  $('result-panel').classList.add('hidden');
  const v = cfg.vehicle || { code: 'volt_gt', paint: '#00e5ff', underglow: '#ff00aa' };
  race = await startRace({
    canvas: $('race-canvas'),
    hud,
    mode,
    track: cfg.track || 'neon_city',
    difficulty: 'medium',
    vehicle: { code: v.code, paint: hexToInt(v.paint), underglow: hexToInt(v.underglow) },
    quality,
    onFinish: showResults,
  });
}

async function showResults({ result, position, total }) {
  const panel = $('result-panel');
  const status = $('result-status');
  $('result-title').textContent = mode === 'time_trial'
    ? 'Time Trial complete'
    : (position === 1 ? 'Victory!' : `Finished ${ordinal(position)}`);
  $('result-summary').textContent = `Total ${formatMs(total)} · Best lap ${formatMs(Math.min(...result.laps))}`;
  status.textContent = 'Saving race…';
  if (result.mode === 'practice') {
    status.textContent = 'Practice laps are not saved.';
    panel.classList.remove('hidden');
    return;
  }
  panel.classList.remove('hidden');

  try {
    const res = await fetch(base + '/api/races/submit.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ ...result, csrf_token: csrf }),
    });
    const data = await res.json();
    status.textContent = data.ok
      ? `+${data.xp_earned} XP and ${data.credits_earned} credits saved to your profile.`
      : (data.error || 'Could not save race.');
  } catch (_) {
    status.textContent = 'Network error: race was not saved.';
  }
}

function ordinal(n) {
  const teens = n % 100 >= 11 && n % 100 <= 13;
  const suffix = teens ? 'th' : ({ 1: 'st', 2: 'nd', 3: 'rd' }[n % 10] || 'th');
  return n + suffix;
}

function formatMs(ms) {
  const m = Math.floor(ms / 60000);
  const s = ((ms % 60000) / 1000).toFixed(2).padStart(5, '0');
  return `${String(m).padStart(2, '0')}:${s}`;
}

$('btn-resume').addEventListener('click', () => race && race.pause());
$('btn-restart').addEventListener('click', () => race && race.restart());
$('btn-again').addEventListener('click', () => { boot(); });

boot().catch((err) => {
  console.error(err);
  const panel = $('result-panel');
  $('result-title').textContent = 'Could not start the race';
  $('result-summary').textContent = 'Your browser may not support WebGL, or a script failed to load.';
  $('result-status').textContent = String(err && err.message ? err.message : err);
  panel.classList.remove('hidden');
});
