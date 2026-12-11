// NEON RUSH - animated 3D backdrop for the login and main menu:
// a slowly orbiting sports car in a neon night city with a cinematic camera drift.
import * as THREE from 'three';
import { buildCarMesh } from '../vehicles/carMesh.js';

export function mountBackdrop(canvas) {
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: false });
  } catch (err) {
    // No WebGL: keep the CSS grid fallback and remove the canvas.
    canvas.remove();
    return null;
  }
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
  renderer.setSize(window.innerWidth, window.innerHeight, false);
  document.body.classList.add('has-3d');

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x05060d);
  scene.fog = new THREE.Fog(0x05060d, 40, 160);
  scene.add(new THREE.AmbientLight(0x404a70, 0.9));
  const key = new THREE.DirectionalLight(0xb0c4ff, 0.7);
  key.position.set(20, 40, 10);
  scene.add(key);

  const ground = new THREE.Mesh(
    new THREE.PlaneGeometry(400, 400),
    new THREE.MeshStandardMaterial({ color: 0x07080f, roughness: 0.9 })
  );
  ground.rotation.x = -Math.PI / 2;
  scene.add(ground);

  // Neon grid on the ground
  const grid = new THREE.GridHelper(400, 80, 0x00e5ff, 0x1a1f40);
  grid.position.y = 0.01;
  scene.add(grid);

  // Buildings in a ring behind the car
  const neon = [0x00e5ff, 0xff00aa, 0xffb800, 0x7b2cff];
  let seed = 11;
  const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
  const bMat = new THREE.MeshStandardMaterial({ color: 0x0c1024, roughness: 0.4, metalness: 0.5 });
  for (let i = 0; i < 60; i++) {
    const a = rnd() * Math.PI * 2;
    const r = 18 + rnd() * 55;
    const h = 12 + rnd() * 60;
    const w = 4 + rnd() * 6;
    const b = new THREE.Mesh(new THREE.BoxGeometry(w, h, w), bMat);
    b.position.set(Math.cos(a) * r, h / 2, Math.sin(a) * r);
    scene.add(b);
    const strip = new THREE.Mesh(
      new THREE.BoxGeometry(w * 0.6, 0.6, 0.1),
      new THREE.MeshBasicMaterial({ color: neon[i % neon.length] })
    );
    strip.position.set(b.position.x, 4 + rnd() * (h - 6), b.position.z);
    strip.lookAt(0, strip.position.y, 0);
    scene.add(strip);
  }

  // Hero car
  const car = buildCarMesh({ paint: 0x00e5ff, underglow: 0xff00aa });
  car.group.scale.setScalar(1.4);
  scene.add(car.group);

  const camera = new THREE.PerspectiveCamera(50, window.innerWidth / window.innerHeight, 0.1, 400);

  // Gentle intro: camera rises into orbit (GSAP if loaded)
  const orbit = { angle: 0, radius: 12, height: 3 };
  if (window.gsap) {
    window.gsap.fromTo(orbit, { radius: 30, height: 12 }, { radius: 12, height: 3, duration: 3, ease: 'power3.out' });
  }

  let raf = 0;
  let t0 = performance.now();
  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = (now - t0) / 1000;
    t0 = now;
    orbit.angle += dt * 0.18;
    car.group.rotation.y += dt * 0.25;
    car.wheels.forEach(w => { w.rotation.x += dt * 4; });
    // Subtle pulsing underglow
    car.glow.material.opacity = 0.35 + Math.sin(now / 400) * 0.1;

    camera.position.set(
      Math.cos(orbit.angle) * orbit.radius,
      orbit.height + Math.sin(now / 2200) * 0.6,
      Math.sin(orbit.angle) * orbit.radius
    );
    camera.lookAt(0, 0.8, 0);
    renderer.render(scene, camera);
  }
  raf = requestAnimationFrame(frame);

  const onResize = () => {
    renderer.setSize(window.innerWidth, window.innerHeight, false);
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
  };
  window.addEventListener('resize', onResize);

  return () => {
    cancelAnimationFrame(raf);
    window.removeEventListener('resize', onResize);
    renderer.dispose();
  };
}
