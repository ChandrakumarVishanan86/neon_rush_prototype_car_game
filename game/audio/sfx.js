// NEON RUSH - procedural sound effects with the Web Audio API (no audio files needed).
// Original synthesised sounds, so no licensing issues.
let ctx = null;
let master = null;
let sfxVolume = 0.8;
let engineOsc = null, engineGain = null;

function ensure() {
  if (!ctx) {
    const AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return null;
    ctx = new AC();
    master = ctx.createGain();
    master.gain.value = sfxVolume;
    master.connect(ctx.destination);
  }
  if (ctx.state === 'suspended') ctx.resume();
  return ctx;
}

export const sfx = {
  setVolume(v) {
    sfxVolume = Math.max(0, Math.min(1, v));
    if (master) master.gain.value = sfxVolume;
  },
  beep(freq = 660, duration = 0.15) {
    if (!ensure()) return;
    const o = ctx.createOscillator();
    const g = ctx.createGain();
    o.type = 'square';
    o.frequency.value = freq;
    g.gain.setValueAtTime(0.25, ctx.currentTime);
    g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
    o.connect(g).connect(master);
    o.start();
    o.stop(ctx.currentTime + duration);
  },
  startEngine() {
    if (!ensure() || engineOsc) return;
    engineOsc = ctx.createOscillator();
    engineGain = ctx.createGain();
    engineOsc.type = 'sawtooth';
    engineOsc.frequency.value = 60;
    engineGain.gain.value = 0.05;
    engineOsc.connect(engineGain).connect(master);
    engineOsc.start();
  },
  updateEngine(speedRatio) {
    if (!engineOsc) return;
    engineOsc.frequency.setTargetAtTime(60 + speedRatio * 140, ctx.currentTime, 0.1);
    engineGain.gain.setTargetAtTime(0.03 + speedRatio * 0.05, ctx.currentTime, 0.1);
  },
  stopEngine() {
    if (!engineOsc) return;
    engineOsc.stop();
    engineOsc.disconnect();
    engineGain.disconnect();
    engineOsc = null;
    engineGain = null;
  },
  victory() {
    [523, 659, 784, 1046].forEach((f, i) => setTimeout(() => sfx.beep(f, 0.25), i * 150));
  },
};
