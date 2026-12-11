// NEON RUSH - background music, generated in code with the Web Audio API (original, no licensed audio).
// A slow synth pad, a pulsing bass and an arpeggio in A minor. It starts on the first user gesture,
// because browsers block audio until the page has been interacted with.
const BPM = 112;
const CHORDS = [[57, 60, 64], [53, 57, 60], [48, 52, 55], [55, 59, 62]]; // Am, F, C, G (MIDI)
const ARP = [0, 1, 2, 1];

const midi = (n) => 440 * Math.pow(2, (n - 69) / 12);

let ctx = null, bus = null, timer = null, step = 0, running = false, volume = 0.35;

function ensure() {
  if (!ctx) {
    const AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return null;
    ctx = new AC();
    bus = ctx.createGain();
    bus.gain.value = volume;
    bus.connect(ctx.destination);
  }
  if (ctx.state === 'suspended') ctx.resume();
  return ctx;
}

function tone(freq, start, dur, type, gainValue) {
  const o = ctx.createOscillator();
  const g = ctx.createGain();
  o.type = type;
  o.frequency.value = freq;
  g.gain.setValueAtTime(0.0001, start);
  g.gain.exponentialRampToValueAtTime(gainValue, start + 0.02);
  g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
  o.connect(g).connect(bus);
  o.start(start);
  o.stop(start + dur + 0.05);
}

function scheduleBar(barStart, chord) {
  const beat = 60 / BPM;
  // Pad: the chord held for one bar
  chord.forEach(n => tone(midi(n - 12), barStart, beat * 4, 'sawtooth', 0.015));
  // Bass: pulse on every beat, root note
  for (let b = 0; b < 4; b++) tone(midi(chord[0] - 24), barStart + b * beat, beat * 0.45, 'square', 0.04);
  // Arpeggio: eighth notes across the chord
  for (let e = 0; e < 8; e++) {
    const note = chord[ARP[e % ARP.length] % chord.length] + 12;
    tone(midi(note), barStart + e * (beat / 2), beat * 0.4, 'triangle', 0.02);
  }
}

function pump() {
  if (!running) return;
  const barLen = (60 / BPM) * 4;
  // Schedule two bars ahead so timing stays steady even when the page is busy
  while (nextBarTime < ctx.currentTime + 2 * barLen) {
    scheduleBar(nextBarTime, CHORDS[step % CHORDS.length]);
    nextBarTime += barLen;
    step++;
  }
  timer = setTimeout(pump, 400);
}

let nextBarTime = 0;

export const music = {
  setVolume(v) {
    volume = Math.max(0, Math.min(1, v));
    if (bus) bus.gain.value = volume;
  },
  /** Starts the loop once the user has interacted with the page. */
  startOnGesture() {
    const go = () => {
      window.removeEventListener('pointerdown', go);
      window.removeEventListener('keydown', go);
      this.start();
    };
    window.addEventListener('pointerdown', go);
    window.addEventListener('keydown', go);
  },
  start() {
    if (running || !ensure()) return;
    running = true;
    nextBarTime = ctx.currentTime + 0.1;
    step = 0;
    pump();
  },
  stop() {
    running = false;
    clearTimeout(timer);
  },
};
