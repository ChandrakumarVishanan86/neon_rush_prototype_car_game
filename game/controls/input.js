// NEON RUSH - keyboard + touch input. Produces a single state object each frame.
const keys = new Set();
const touch = { accel: false, brake: false, handbrake: false, nitro: false, steer: 0 };

export const input = {
  get state() {
    const k = (...codes) => codes.some(c => keys.has(c));
    let steer = 0;
    if (k('KeyA', 'ArrowLeft')) steer -= 1;
    if (k('KeyD', 'ArrowRight')) steer += 1;
    if (touch.steer !== 0) steer = touch.steer;
    return {
      throttle: k('KeyW', 'ArrowUp') || touch.accel,
      brake: k('KeyS', 'ArrowDown') || touch.brake,
      handbrake: k('Space') || touch.handbrake,
      nitro: k('ShiftLeft', 'ShiftRight') || touch.nitro,
      steer: Math.max(-1, Math.min(1, steer)),
      pause: false,
    };
  },
  onPause: null,
};

export function bindKeyboard() {
  const down = (e) => {
    if (['Space', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.code)) e.preventDefault();
    if (e.code === 'Escape' && !e.repeat && input.onPause) input.onPause();
    keys.add(e.code);
  };
  const up = (e) => keys.delete(e.code);
  window.addEventListener('keydown', down);
  window.addEventListener('keyup', up);
  window.addEventListener('blur', () => keys.clear());
  return () => {
    window.removeEventListener('keydown', down);
    window.removeEventListener('keyup', up);
  };
}

/** Binds on-screen buttons. Elements carry data-control="accel|brake|handbrake|nitro|left|right". */
export function bindTouch(root) {
  const map = { accel: 'accel', brake: 'brake', handbrake: 'handbrake', nitro: 'nitro' };
  const cleanups = [];
  root.querySelectorAll('[data-control]').forEach(el => {
    const name = el.dataset.control;
    const press = (on) => {
      if (map[name]) touch[map[name]] = on;
      if (name === 'left') touch.steer = on ? -1 : 0;
      if (name === 'right') touch.steer = on ? 1 : 0;
      el.classList.toggle('is-active', on);
    };
    const start = (e) => { e.preventDefault(); press(true); };
    const end = (e) => { e.preventDefault(); press(false); };
    el.addEventListener('pointerdown', start);
    el.addEventListener('pointerup', end);
    el.addEventListener('pointercancel', end);
    el.addEventListener('pointerleave', end);
    cleanups.push(() => {
      el.removeEventListener('pointerdown', start);
      el.removeEventListener('pointerup', end);
    });
  });
  return () => cleanups.forEach(fn => fn());
}
