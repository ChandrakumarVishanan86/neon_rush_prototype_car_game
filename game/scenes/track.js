// NEON RUSH - generic track builder. Draws a road ribbon, kerb lines, scenery and checkpoints
// for any definition in trackDefs.js.
import * as THREE from 'three';
import { TRACKS } from './trackDefs.js';

export function buildTrack(scene, code) {
  const def = TRACKS[code];
  if (!def) throw new Error('Unknown track: ' + code);
  const ROAD_WIDTH = def.width;

  scene.fog = new THREE.Fog(def.fog[0], def.fog[1], def.fog[2]);
  scene.background = new THREE.Color(def.fog[0]);

  const curve = new THREE.CatmullRomCurve3(
    def.points.map(([x, z]) => new THREE.Vector3(x, 0, z)), true, 'catmullrom', 0.5
  );
  const samples = curve.getSpacedPoints(400);
  const N = samples.length;

  // Road ribbon
  const positions = [], indices = [];
  for (let i = 0; i < N; i++) {
    const p = samples[i], next = samples[(i + 1) % N];
    const t = new THREE.Vector3().subVectors(next, p).normalize();
    const side = new THREE.Vector3(-t.z, 0, t.x).multiplyScalar(ROAD_WIDTH / 2);
    positions.push(p.x + side.x, 0, p.z + side.z, p.x - side.x, 0, p.z - side.z);
    const a = i * 2, b = a + 1, c = ((i + 1) % N) * 2, d = c + 1;
    indices.push(a, c, b, b, c, d);
  }
  const roadGeo = new THREE.BufferGeometry();
  roadGeo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  roadGeo.setIndex(indices);
  roadGeo.computeVertexNormals();
  const roadColour = def.theme === 'desert' ? 0x8a6a3c : 0x15172a;
  scene.add(new THREE.Mesh(roadGeo, new THREE.MeshStandardMaterial({ color: roadColour, roughness: 0.6, metalness: 0.2 })));

  // Kerb lines
  const lineA = [], lineB = [];
  for (let i = 0; i <= N; i++) {
    const p = samples[i % N], n = samples[(i + 1) % N];
    const t = new THREE.Vector3().subVectors(n, p).normalize();
    const s = new THREE.Vector3(-t.z, 0, t.x).multiplyScalar(ROAD_WIDTH / 2 + 0.2);
    lineA.push(new THREE.Vector3(p.x + s.x, 0.05, p.z + s.z));
    lineB.push(new THREE.Vector3(p.x - s.x, 0.05, p.z - s.z));
  }
  scene.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(lineA), new THREE.LineBasicMaterial({ color: def.edge[0] })));
  scene.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(lineB), new THREE.LineBasicMaterial({ color: def.edge[1] })));

  // Ground
  const ground = new THREE.Mesh(new THREE.PlaneGeometry(700, 700), new THREE.MeshStandardMaterial({ color: def.ground, roughness: 0.95 }));
  ground.rotation.x = -Math.PI / 2;
  ground.position.y = -0.02;
  scene.add(ground);

  // Scenery placed in a ring just outside the road
  let maxR = 0;
  for (const s of samples) maxR = Math.max(maxR, Math.hypot(s.x, s.z));
  let seed = code.length * 97 + 7;
  const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
  const clear = ROAD_WIDTH / 2 + 10;
  const sceneryPoints = [];
  const tries = def.theme === 'desert' || def.theme === 'mountain' ? 110 : 90;
  for (let i = 0; i < tries; i++) {
    const a = rnd() * Math.PI * 2;
    const r = maxR * (0.7 + rnd() * 0.9);
    const x = Math.cos(a) * r, z = Math.sin(a) * r;
    if (samples.some(s => Math.hypot(s.x - x, s.z - z) < clear)) continue;
    sceneryPoints.push({ x, z });
  }

  if (def.theme === 'city' || def.theme === 'highway') {
    const neon = [0x00e5ff, 0xff00aa, 0xffb800, 0x7b2cff];
    const mat = new THREE.MeshStandardMaterial({ color: 0x0c1024, roughness: 0.4, metalness: 0.5, emissive: 0x1a2550, emissiveIntensity: 0.9 });
    sceneryPoints.forEach((p, i) => {
      const h = def.theme === 'highway' ? 12 + rnd() * 18 : 20 + rnd() * 80;
      const w = 8 + rnd() * 10;
      const b = new THREE.Mesh(new THREE.BoxGeometry(w, h, w), mat);
      b.position.set(p.x, h / 2, p.z);
      scene.add(b);
      const sign = new THREE.Mesh(new THREE.BoxGeometry(w * 0.7, 1.4, 0.2), new THREE.MeshBasicMaterial({ color: neon[i % neon.length] }));
      sign.position.set(p.x, 6 + rnd() * Math.max(1, h - 10), p.z + w / 2 + 0.15);
      sign.lookAt(p.x, sign.position.y, p.z);
      scene.add(sign);
    });
  } else if (def.theme === 'mountain') {
    const rockMat = new THREE.MeshStandardMaterial({ color: 0x4a4636, roughness: 0.95 });
    sceneryPoints.forEach(p => {
      const s = 6 + rnd() * 16;
      const rock = new THREE.Mesh(new THREE.DodecahedronGeometry(s, 0), rockMat);
      rock.position.set(p.x, s * 0.5, p.z);
      rock.rotation.set(rnd(), rnd(), rnd());
      scene.add(rock);
    });
  } else if (def.theme === 'desert') {
    const rockMat = new THREE.MeshStandardMaterial({ color: 0x7a5a34, roughness: 1 });
    sceneryPoints.forEach(p => {
      const h = 4 + rnd() * 22;
      const pillar = new THREE.Mesh(new THREE.ConeGeometry(4 + rnd() * 6, h, 6), rockMat);
      pillar.position.set(p.x, h / 2, p.z);
      scene.add(pillar);
    });
  }

  // Street lamps on the kerb (city and highway only)
  if (def.theme === 'city' || def.theme === 'highway') {
    for (let i = 0; i < N; i += 8) {
      const p = samples[i];
      const lamp = new THREE.Mesh(new THREE.SphereGeometry(0.5, 8, 8), new THREE.MeshBasicMaterial({ color: 0xffe6a0 }));
      lamp.position.set(p.x, 7, p.z);
      scene.add(lamp);
    }
  }

  // Checkpoints: one gate per control point, in track order. Gate 0 is the start/finish line.
  const G = def.points.length;
  const gates = def.points.map((_, idx) => {
    const si = Math.round((idx / G) * N) % N;
    const p = samples[si], next = samples[(si + 1) % N];
    const angle = Math.atan2(next.x - p.x, next.z - p.z);
    return { x: p.x, z: p.z, angle, index: idx };
  });

  const finish = gates[0];
  const finishMesh = new THREE.Mesh(new THREE.PlaneGeometry(ROAD_WIDTH, 1.2), new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.6 }));
  finishMesh.rotation.x = -Math.PI / 2;
  finishMesh.rotation.z = finish.angle;
  finishMesh.position.set(finish.x, 0.06, finish.z);
  scene.add(finishMesh);

  return { samples, gates, laps: def.laps, width: ROAD_WIDTH, startAngle: gates[0].angle, def };
}
