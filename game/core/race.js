// NEON RUSH - race controller: Rapier physics world, cars, laps, checkpoints,
// countdown, pause/restart, chase camera and results. Entry point: startRace().
import * as THREE from 'three';
import * as RAPIER from 'rapier';
import { buildCarMesh, CAR_SIZE } from '../vehicles/carMesh.js';
import { buildTrack } from '../scenes/track.js';
import { TRACKS } from '../scenes/trackDefs.js';
import { createAiDriver } from '../ai/ai.js';
import { input, bindKeyboard, bindTouch } from '../controls/input.js';
import { sfx } from '../audio/sfx.js';

const FIXED_DT = 1 / 60;
const GATE_RADIUS = 14;
const AI_NAMES = ['Kurai', 'Vortex', 'Nyx', 'Ryu'];

export async function startRace(opts) {
  const {
    canvas, hud, onFinish, difficulty = 'medium', quality = 'medium',
    vehicle = { code: 'volt_gt', paint: 0x00e5ff, underglow: 0xff00aa },
    mode = 'quick',                 // quick | time_trial | practice
    track: trackCode = 'neon_city',
  } = opts;
  if (!TRACKS[trackCode]) throw new Error('Unknown track');
  // Mode rules: Time Trial = no rivals, timed, saved. Practice = no rivals, endless laps, nothing saved.
  const aiCount = mode === 'quick' ? 3 : 0;
  const LAPS = TRACKS[trackCode].laps;
  const LAPS_TARGET = mode === 'practice' ? Infinity : LAPS;

  await RAPIER.init();
  const world = new RAPIER.World({ x: 0, y: -19.6, z: 0 });

  // ----- Renderer / scene -----
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: quality !== 'low' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, quality === 'high' ? 2 : 1.25));
  renderer.setSize(window.innerWidth, window.innerHeight, false);
  renderer.shadowMap.enabled = quality !== 'low';

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x05060d);
  scene.fog = new THREE.Fog(0x05060d, 90, 340);
  scene.add(new THREE.HemisphereLight(0x8fa6ff, 0x101020, 0.9));
  scene.add(new THREE.AmbientLight(0x404a70, 0.5));
  const sun = new THREE.DirectionalLight(0x9fb4ff, 0.6);
  sun.position.set(40, 80, 20);
  scene.add(sun);

  const camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 800);
  camera.position.set(0, 80, 120);

  const track = buildTrack(scene, trackCode);
  const ROAD_WIDTH = track.width;
  const N = track.samples.length;
  const G = track.gates.length;

  // Ground collider for physics (visual ground is drawn by buildTrack)
  world.createCollider(RAPIER.ColliderDesc.cuboid(600, 0.5, 600).setTranslation(0, -0.5, 0));

  // ----- Cars -----
  const cars = [];
  function makeCar({ isPlayer, paint, underglow, name, difficulty: diff, startSlot }) {
    const mesh = buildCarMesh({ paint, underglow });
    scene.add(mesh.group);
    const bodyDesc = RAPIER.RigidBodyDesc.dynamic().setLinearDamping(0.15).setAngularDamping(4.0);
    const body = world.createRigidBody(bodyDesc);
    body.setEnabledRotations(false, true, false, true);
    world.createCollider(
      RAPIER.ColliderDesc.cuboid(CAR_SIZE.x, CAR_SIZE.y, CAR_SIZE.z).setMass(900).setFriction(0.4).setRestitution(0.05),
      body
    );
    const car = {
      name, isPlayer, body, mesh,
      heading: track.startAngle,
      speed: 0, nitro: 100, nitroActive: false,
      nextGate: 1, lapsDone: 0, lapTimes: [], lastLapStart: 0,
      finished: false, distance: 0, progress: 0,
      ai: isPlayer ? null : createAiDriver(track.samples, diff, 0),
      startSlot,
    };
    cars.push(car);
    resetCar(car);
    return car;
  }

  function resetCar(car) {
    const slot = car.startSlot;
    const p = track.samples[(N - slot * 6) % N];
    const q = track.samples[(N - slot * 6 + 1) % N];
    car.heading = Math.atan2(q.x - p.x, q.z - p.z);
    const side = (slot % 2 === 0 ? -1 : 1) * 4;
    const sx = p.x + Math.cos(car.heading) * side;
    const sz = p.z - Math.sin(car.heading) * side;
    car.body.setTranslation({ x: sx, y: 0.9, z: sz }, true);
    car.body.setLinvel({ x: 0, y: 0, z: 0 }, true);
    car.body.setAngvel({ x: 0, y: 0, z: 0 }, true);
    car.nextGate = 1; car.lapsDone = 0; car.lapTimes = []; car.finished = false;
    car.distance = 0; car.speed = 0; car.nitro = 100; car.nitroActive = false;
    car.ai && (car.ai.index = (N - slot * 6) % N);
    car.lastLapStart = 0;
    car.lastIndex = (N - slot * 6 + N) % N; // local nearest-point search restarts at the grid
  }

  const playerCar = makeCar({
    isPlayer: true, paint: vehicle.paint, underglow: vehicle.underglow, name: 'YOU', startSlot: 0,
  });
  for (let i = 0; i < aiCount; i++) {
    makeCar({
      isPlayer: false, paint: [0xff00aa, 0xffb800, 0x7b2cff][i], underglow: [0x00e5ff, 0xff00aa, 0xffb800][i],
      name: AI_NAMES[i], difficulty, startSlot: i + 1,
    });
  }

  // ----- Race state -----
  let state = 'countdown';  // countdown | running | paused | finished
  let raceTime = 0;
  let countdownLeft = 3.5;
  let accumulator = 0;
  let introActive = false;
  let last = performance.now();
  let rafId = 0;

  function nearestSample(x, z, hint) {
    let best = hint, bestD = Infinity;
    for (let i = hint - 25; i <= hint + 25; i++) {
      const idx = ((i % N) + N) % N;
      const s = track.samples[idx];
      const d = (s.x - x) ** 2 + (s.z - z) ** 2;
      if (d < bestD) { bestD = d; best = idx; }
    }
    return { index: ((best % N) + N) % N, dist: Math.sqrt(bestD) };
  }

  // ----- Per-car drive model (Rapier body, arcade-style tyre model) -----
  const TUNING = { maxSpeed: 44, accel: 22, brakeDecel: 42, turnRate: 1.9, gripNormal: 9, gripDrift: 1.6 };

  function drive(car, inp, dt) {
    const lv = car.body.linvel();
    const h = car.heading;
    const fx = Math.sin(h), fz = Math.cos(h);
    const rx = Math.cos(h), rz = -Math.sin(h);
    let fwd = lv.x * fx + lv.z * fz;
    let lat = lv.x * rx + lv.z * rz;

    // Track boundaries: soft wall that nudges the car back to the road
    const pos = car.body.translation();
    const near = nearestSample(pos.x, pos.z, car.lastIndex ?? 0);
    car.lastIndex = near.index;
    const offRoad = near.dist > ROAD_WIDTH / 2;
    let nudgeX = 0, nudgeZ = 0;
    if (near.dist > ROAD_WIDTH / 2 + 1.5) {
      const s = track.samples[near.index];
      const dx = s.x - pos.x, dz = s.z - pos.z;
      const len = Math.hypot(dx, dz) || 1;
      nudgeX = (dx / len) * 6;
      nudgeZ = (dz / len) * 6;
    }

    // Steering (only meaningful when moving)
    const speedAbs = Math.abs(fwd);
    const turnFactor = Math.min(1, speedAbs / 12);
    const dir = fwd >= -0.5 ? 1 : -1;
    car.heading += inp.steer * TUNING.turnRate * turnFactor * dir * dt;
    car.steerAngle = inp.steer * 0.5;

    // Engine / braking
    const top = TUNING.maxSpeed * (car.nitroActive ? 1.45 : 1) * (offRoad ? 0.6 : 1) * (car.aiTopMul ?? 1);
    if (inp.throttle) {
      if (fwd < top) fwd = Math.min(top, fwd + TUNING.accel * (car.nitroActive ? 1.5 : 1) * dt);
    }
    if (inp.brake) {
      fwd = fwd > 0 ? Math.max(0, fwd - TUNING.brakeDecel * dt) : Math.max(-12, fwd - 10 * dt);
    }
    if (!inp.throttle && !inp.brake) {
      fwd *= Math.exp(-0.6 * dt); // coasting drag
    }

    // Grip: handbrake / drift breaks lateral grip, normal driving kills sideways slip
    const grip = inp.handbrake ? TUNING.gripDrift : TUNING.gripNormal;
    lat *= Math.exp(-grip * dt);
    car.drifting = inp.handbrake && speedAbs > 10 && Math.abs(lat) > 3;

    const nvx = fx * fwd + rx * lat + nudgeX;
    const nvz = fz * fwd + rz * lat + nudgeZ;
    const half = car.heading / 2;
    car.body.setRotation({ x: 0, y: Math.sin(half), z: 0, w: Math.cos(half) }, true);
    car.body.setLinvel({ x: nvx, y: lv.y, z: nvz }, true);
    car.speed = Math.abs(fwd);
    car.distance += Math.abs(fwd) * dt;
    car.brakeOn = inp.brake;
    return { offRoad };
  }

  function aiInputs(car, dt) {
    const t = car.body.translation();
    const v = car.body.linvel();
    const others = cars.filter(c => c !== car).map(c => c.body.translation());
    const thought = car.ai.think({ x: t.x, z: t.z }, car.heading, Math.hypot(v.x, v.z), others, dt);
    car.aiTopMul = car.ai.cfg.topSpeed / TUNING.maxSpeed;
    return { ...thought, handbrake: false, nitro: false };
  }

  // Checkpoint / lap tracking: gates must be passed in order, then the start gate closes a lap
  function updateLaps(car) {
    const t = car.body.translation();
    const gate = track.gates[car.nextGate % G];
    const d = Math.hypot(t.x - gate.x, t.z - gate.z);
    if (d < GATE_RADIUS && car.nextGate !== 0) {
      car.nextGate = (car.nextGate + 1) % G;
      if (car.nextGate === 0) {
        // completed a full lap through every checkpoint, next pass through gate 0 is the finish
      }
    }
    // Finish gate: index 0 reached after visiting all other gates
    const finish = track.gates[0];
    if (car.nextGate === 0 && Math.hypot(t.x - finish.x, t.z - finish.z) < GATE_RADIUS) {
      const now = raceTime;
      car.lapTimes.push(Math.round((now - car.lastLapStart) * 1000));
      car.lastLapStart = now;
      car.lapsDone++;
      car.nextGate = 1;
      if (car.isPlayer && car.lapsDone < LAPS_TARGET) sfx.beep(880, 0.2);
      if (car.lapsDone >= LAPS_TARGET) {
        car.finished = true;
        car.finishTime = now;
      }
    }
  }

  function computeProgress(car) {
    const t = car.body.translation();
    const gate = track.gates[car.nextGate % G];
    const d = Math.hypot(t.x - gate.x, t.z - gate.z);
    car.progress = car.lapsDone * G * 10 + car.nextGate * 10 - Math.min(9, d / 20);
  }

  function updatePhysicsOnce(dt) {
    for (const car of cars) {
      if (car.finished) {
        car.body.setLinvel({ x: 0, y: car.body.linvel().y, z: 0 }, true);
        continue;
      }
      const inp = car.isPlayer ? { ...input.state } : aiInputs(car, dt);
      if (car.isPlayer) {
        car.nitroActive = inp.nitro && car.nitro > 0;
        if (car.nitroActive) car.nitro = Math.max(0, car.nitro - 35 * dt);
        else car.nitro = Math.min(100, car.nitro + 6 * dt);
      } else if (car.ai) {
        car.nitroActive = false;
      }
      drive(car, inp, dt);
    }
    world.step();
    for (const car of cars) {
      if (!car.finished) updateLaps(car);
      computeProgress(car);
    }
  }

  // ----- Rendering helpers -----
  function syncVisuals(dt) {
    for (const car of cars) {
      const t = car.body.translation();
      // Collider centre sits at y=0.4 on the ground; mesh origin is 0.23 above it so wheels touch the road
      car.mesh.group.position.set(t.x, t.y + 0.23, t.z);
      car.mesh.group.rotation.set(0, car.heading, 0);
      // Wheels: rotate with speed; front wheels steer
      const spin = car.speed * dt / 0.38;
      car.mesh.wheels.forEach((w, i) => {
        w.rotation.x += spin;
        if (i < 2) w.parent && (w.rotation.y = car.steerAngle ?? 0);
      });
      car.mesh.brakeMat.color.setHex(car.brakeOn ? 0xff0030 : 0x770010);
    }
  }

  const chase = { pos: new THREE.Vector3(), look: new THREE.Vector3() };
  function updateCamera(dt) {
    if (introActive) return; // the GSAP intro owns the camera until it finishes
    const p = playerCar.mesh.group;
    const back = new THREE.Vector3(Math.sin(playerCar.heading), 0, Math.cos(playerCar.heading));
    const desired = p.position.clone().addScaledVector(back, -9.5).add(new THREE.Vector3(0, 3.8 + Math.min(playerCar.speed, 60) * 0.02, 0));
    const lerp = 1 - Math.exp(-6 * dt);
    camera.position.lerp(desired, lerp);
    chase.look.lerp(p.position.clone().add(new THREE.Vector3(0, 1.2, 0)), lerp);
    camera.lookAt(chase.look);
    const targetFov = playerCar.nitroActive ? 74 : 60;
    camera.fov += (targetFov - camera.fov) * (1 - Math.exp(-4 * dt));
    camera.updateProjectionMatrix();
  }

  // Intro cinematic: swoop from above the start line to the chase view
  function playIntro() {
    const t = playerCar.body.translation();
    const p = new THREE.Vector3(t.x, 1, t.z);
    camera.position.set(p.x + 40, 60, p.z + 60);
    camera.lookAt(p);
    introActive = true;
    const end = {
      x: p.x - Math.sin(playerCar.heading) * 9.5,
      y: 5,
      z: p.z - Math.cos(playerCar.heading) * 9.5,
    };
    const done = () => { introActive = false; };
    if (window.gsap) {
      window.gsap.to(camera.position, { ...end, duration: 2.4, ease: 'power2.inOut', onComplete: done });
    } else {
      setTimeout(done, 2400); // GSAP failed to load: fall back to a hard cut
      camera.position.set(end.x, end.y, end.z);
    }
  }

  // ----- HUD -----
  function updateHud() {
    if (!hud) return;
    const kmh = Math.round(playerCar.speed * 3.6);
    hud.speed && (hud.speed.textContent = kmh);
    hud.lap && (hud.lap.textContent = LAPS_TARGET === Infinity ? `LAP ${playerCar.lapsDone + 1}` : `${Math.min(playerCar.lapsDone + 1, LAPS_TARGET)} / ${LAPS_TARGET}`);
    hud.time && (hud.time.textContent = formatTime(raceTime));
    hud.nitro && (hud.nitro.style.width = playerCar.nitro + '%');
    if (hud.position) {
      const order = [...cars].sort((a, b) => b.progress - a.progress);
      hud.position.textContent = `${order.indexOf(playerCar) + 1} / ${cars.length}`;
    }
  }

  function formatTime(s) {
    const m = Math.floor(s / 60);
    const sec = (s - m * 60).toFixed(2).padStart(5, '0');
    return `${String(m).padStart(2, '0')}:${sec}`;
  }

  function showCountdown(text) {
    if (hud && hud.countdown) {
      hud.countdown.textContent = text;
      hud.countdown.classList.remove('pulse');
      void hud.countdown.offsetWidth;
      hud.countdown.classList.add('pulse');
    }
  }

  // ----- Main loop -----
  function frame(now) {
    rafId = requestAnimationFrame(frame);
    const dt = Math.min(0.05, (now - last) / 1000);
    last = now;
    if (state === 'paused' || state === 'finished') { renderer.render(scene, camera); return; }

    if (state === 'countdown') {
      const before = Math.ceil(countdownLeft);
      countdownLeft -= dt;
      const after = Math.ceil(countdownLeft);
      if (after !== before && after > 0) { sfx.beep(660, 0.18); showCountdown(String(after)); }
      if (countdownLeft <= 0) {
        state = 'running';
        sfx.beep(1320, 0.4);
        showCountdown('GO!');
        setTimeout(() => hud.countdown && hud.countdown.classList.add('hidden'), 700);
        sfx.startEngine();
      }
    } else if (state === 'running') {
      raceTime += dt;
      accumulator += dt;
      while (accumulator >= FIXED_DT) {
        updatePhysicsOnce(FIXED_DT);
        accumulator -= FIXED_DT;
      }
      // Distance is tracked on the car itself; nothing else to accumulate here
      sfx.updateEngine(Math.min(1, playerCar.speed / TUNING.maxSpeed));
      if (playerCar.finished) finishRace();
    }

    syncVisuals(dt);
    updateCamera(dt);
    updateHud();
    renderer.render(scene, camera);
  }

  function finishRace() {
    if (state === 'finished') return;
    state = 'finished';
    sfx.stopEngine();
    sfx.victory();
    const order = [...cars].sort((a, b) => b.progress - a.progress);
    const position = order.indexOf(playerCar) + 1;
    const total = Math.round(playerCar.finishTime * 1000);
    const result = {
      track: trackCode,
      vehicle: vehicle.code,
      mode,
      ai_difficulty: mode === 'quick' ? difficulty : null,
      laps: playerCar.lapTimes,
      total_ms: total,
      position,
      distance_m: Math.round(playerCar.distance),
      opponents: cars.length - 1,
    };
    if (onFinish) onFinish({ result, position, total, laps: playerCar.lapTimes });
  }

  // ----- Controls -----
  const unbindKeys = bindKeyboard();
  const unbindTouch = hud && hud.touchRoot ? bindTouch(hud.touchRoot) : () => {};

  function pause() {
    if (state === 'running') { state = 'paused'; sfx.stopEngine(); if (hud.pause) hud.pause.classList.remove('hidden'); }
    else if (state === 'paused') { state = 'running'; sfx.startEngine(); last = performance.now(); if (hud.pause) hud.pause.classList.add('hidden'); }
  }
  input.onPause = pause;

  function restart() {
    cars.forEach(resetCar);
    raceTime = 0; accumulator = 0; countdownLeft = 3.5;
    state = 'countdown';
    if (hud.pause) hud.pause.classList.add('hidden');
    if (hud.countdown) hud.countdown.classList.remove('hidden');
    playIntro();
  }

  function dispose() {
    cancelAnimationFrame(rafId);
    unbindKeys(); unbindTouch();
    sfx.stopEngine();
    input.onPause = null;
    renderer.dispose();
  }

  // Start
  playIntro();
  rafId = requestAnimationFrame((t) => { last = t; frame(t); });

  window.addEventListener('resize', () => {
    renderer.setSize(window.innerWidth, window.innerHeight, false);
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
  });

  return { pause, restart, dispose, get state() { return state; } };
}
