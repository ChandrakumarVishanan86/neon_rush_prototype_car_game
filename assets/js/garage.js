// NEON RUSH - garage page logic: car list, specs, 3D preview, saving customization.
import { createGarageViewer } from '../../game/vehicles/garageViewer.js';

const data = window.NR_GARAGE;
const base = document.querySelector('meta[name="app-base"]')?.content || '';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const list = document.getElementById('car-list');
const specs = document.getElementById('car-specs');
const form = document.getElementById('custom-form');
const status = document.getElementById('custom-status');
const DEFAULTS = { paint_color: '#00e5ff', underglow_color: '#ff00aa', wheel_style: 'standard', spoiler: 'none', body_kit: 'stock', decal: 'none' };

const viewer = createGarageViewer(document.getElementById('viewer'));
let selected = null;

function renderList() {
  list.innerHTML = '';
  data.vehicles.forEach(car => {
    const row = document.createElement('div');
    row.className = 'card-item' + (car.owned ? '' : ' is-locked') + (selected && selected.code === car.code ? ' is-selected' : '');
    row.innerHTML = `<div><strong>${car.name}</strong><div class="note">${car.category}</div></div>`;
    if (car.owned) {
      row.insertAdjacentHTML('beforeend', '<span class="badge badge--ok">Owned</span>');
      row.style.cursor = 'pointer';
      row.addEventListener('click', () => select(car));
    } else {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn';
      const affordable = data.credits >= car.unlock_cost;
      btn.disabled = !affordable;
      btn.textContent = affordable ? `Unlock · ${car.unlock_cost.toLocaleString()} cr` : `Need ${car.unlock_cost.toLocaleString()} cr`;
      btn.addEventListener('click', () => unlock(car, btn));
      row.appendChild(btn);
    }
    list.appendChild(row);
  });
}

function renderSpecs(car) {
  const bars = [['Speed', car.speed], ['Acceleration', car.acceleration], ['Handling', car.handling], ['Braking', car.braking]];
  specs.innerHTML = bars.map(([k, v]) =>
    `<div style="margin-bottom:8px">${k} <span style="float:right">${v}/100</span>
      <div style="height:6px;background:rgba(255,255,255,.08);border-radius:3px"><div style="height:100%;width:${v}%;background:linear-gradient(90deg,var(--cyan),var(--magenta));border-radius:3px"></div></div></div>`
  ).join('');
}

function fillForm(code) {
  const saved = { ...DEFAULTS, ...(data.customs[code] || {}) };
  Object.entries(saved).forEach(([k, v]) => { const el = form.elements[k]; if (el) el.value = v; });
  viewer.setCar({ paint: parseInt(saved.paint_color.slice(1), 16), underglow: parseInt(saved.underglow_color.slice(1), 16) });
}

function select(car) {
  selected = car;
  renderList();
  renderSpecs(car);
  fillForm(car.code);
  status.textContent = '';
}

// Live preview while changing colours
form.elements.paint_color.addEventListener('input', () => previewColours());
form.elements.underglow_color.addEventListener('input', () => previewColours());
function previewColours() {
  viewer.setCar({
    paint: parseInt(form.elements.paint_color.value.slice(1), 16),
    underglow: parseInt(form.elements.underglow_color.value.slice(1), 16),
  });
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!selected) return;
  const btn = document.getElementById('save-custom');
  btn.disabled = true;
  const payload = Object.fromEntries(new FormData(form).entries());
  payload.vehicle = selected.code;
  payload.csrf_token = csrf;
  try {
    const res = await fetch(base + '/api/vehicles/save_customization.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload),
    });
    const json = await res.json();
    if (json.ok) {
      data.customs[selected.code] = { code: selected.code, ...payload };
      status.textContent = 'Saved.';
      status.style.color = 'var(--ok)';
    } else {
      status.textContent = json.error || 'Could not save.';
      status.style.color = 'var(--danger)';
    }
  } catch (_) {
    status.textContent = 'Network error. Not saved.';
    status.style.color = 'var(--danger)';
  }
  btn.disabled = false;
});

async function unlock(car, btn) {
  btn.disabled = true;
  try {
    const res = await fetch(base + '/api/vehicles/unlock.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
      body: JSON.stringify({ vehicle: car.code, csrf_token: csrf }),
    });
    const json = await res.json();
    if (json.ok) {
      car.owned = true;
      data.credits = json.credits_left;
      creditsEl.textContent = data.credits.toLocaleString();
      status.textContent = json.message;
      status.style.color = 'var(--ok)';
      renderList();
      select(car);
      return;
    }
    status.textContent = json.error || 'Could not unlock.';
    status.style.color = 'var(--danger)';
  } catch (_) {
    status.textContent = 'Network error. Nothing was unlocked.';
    status.style.color = 'var(--danger)';
  }
  btn.disabled = false;
}

const creditsEl = document.getElementById('credits');
creditsEl.textContent = data.credits.toLocaleString();

const first = data.vehicles.find(v => v.owned);
if (first) select(first);
else renderList();
