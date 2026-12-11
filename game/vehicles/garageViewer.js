// NEON RUSH - garage viewer: shows the selected car, drag to rotate, wheel/pinch to zoom.
import * as THREE from 'three';
import { buildCarMesh } from './carMesh.js';

export function createGarageViewer(container) {
  const renderer = new THREE.WebGLRenderer({ antialias: true });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.setSize(container.clientWidth, container.clientHeight);
  container.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  scene.add(new THREE.AmbientLight(0x404a70, 1.0));
  const key = new THREE.DirectionalLight(0xb0c4ff, 1.2);
  key.position.set(5, 8, 6);
  scene.add(key);
  const floor = new THREE.Mesh(
    new THREE.CircleGeometry(4, 64),
    new THREE.MeshStandardMaterial({ color: 0x0b0e1f, roughness: 0.6 })
  );
  floor.rotation.x = -Math.PI / 2;
  floor.position.y = -0.7;
  scene.add(floor);

  const camera = new THREE.PerspectiveCamera(40, container.clientWidth / container.clientHeight, 0.1, 100);
  const cam = { yaw: 0.6, pitch: 0.25, dist: 9 };

  let car = null;
  function setCar(options) {
    if (car) { scene.remove(car.group); car.group.traverse(o => { if (o.geometry) o.geometry.dispose(); }); }
    car = buildCarMesh(options);
    car.group.scale.setScalar(1.0);
    scene.add(car.group);
  }

  // Drag to rotate
  let dragging = false, lastX = 0, lastY = 0;
  const el = renderer.domElement;
  el.addEventListener('pointerdown', (e) => { dragging = true; lastX = e.clientX; lastY = e.clientY; el.setPointerCapture(e.pointerId); });
  el.addEventListener('pointermove', (e) => {
    if (!dragging) return;
    cam.yaw -= (e.clientX - lastX) * 0.01;
    cam.pitch = Math.max(0.05, Math.min(0.8, cam.pitch + (e.clientY - lastY) * 0.005));
    lastX = e.clientX; lastY = e.clientY;
  });
  const stop = () => { dragging = false; };
  el.addEventListener('pointerup', stop);
  el.addEventListener('pointercancel', stop);
  // Zoom with wheel
  el.addEventListener('wheel', (e) => {
    e.preventDefault();
    cam.dist = Math.max(4, Math.min(14, cam.dist + e.deltaY * 0.01));
  }, { passive: false });

  let raf = 0;
  function frame() {
    raf = requestAnimationFrame(frame);
    if (!dragging) cam.yaw += 0.003; // slow idle turntable
    camera.position.set(
      Math.sin(cam.yaw) * Math.cos(cam.pitch) * cam.dist,
      Math.sin(cam.pitch) * cam.dist + 0.8,
      Math.cos(cam.yaw) * Math.cos(cam.pitch) * cam.dist
    );
    camera.lookAt(0, 0.2, 0);
    renderer.render(scene, camera);
  }
  frame();

  const onResize = () => {
    const w = container.clientWidth, h = container.clientHeight;
    renderer.setSize(w, h);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
  };
  window.addEventListener('resize', onResize);

  return {
    setCar,
    dispose() {
      cancelAnimationFrame(raf);
      window.removeEventListener('resize', onResize);
      renderer.dispose();
      el.remove();
    },
  };
}
