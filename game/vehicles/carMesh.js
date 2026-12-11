// NEON RUSH - procedural sports car mesh (no external model needed).
import * as THREE from 'three';

export const CAR_SIZE = { x: 1.0, y: 0.4, z: 2.0 }; // half-extents used by physics

export function buildCarMesh({ paint = 0x00e5ff, underglow = 0xff00aa } = {}) {
  const group = new THREE.Group();

  const bodyMat = new THREE.MeshStandardMaterial({ color: paint, metalness: 0.35, roughness: 0.35, emissive: paint, emissiveIntensity: 0.12 });
  const glassMat = new THREE.MeshStandardMaterial({ color: 0x080c1a, metalness: 0.9, roughness: 0.05 });
  const darkMat = new THREE.MeshStandardMaterial({ color: 0x111111, roughness: 0.8 });

  const body = new THREE.Mesh(new THREE.BoxGeometry(2.0, 0.6, 4.0), bodyMat);
  body.position.y = 0.1;
  group.add(body);

  const cabin = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.5, 2.0), glassMat);
  cabin.position.set(0, 0.6, -0.2);
  group.add(cabin);

  // Wheels
  const wheelGeo = new THREE.CylinderGeometry(0.38, 0.38, 0.3, 20);
  wheelGeo.rotateZ(Math.PI / 2);
  const wheels = [];
  for (const [x, z] of [[-1.05, 1.3], [1.05, 1.3], [-1.05, -1.3], [1.05, -1.3]]) {
    const w = new THREE.Mesh(wheelGeo, darkMat);
    w.position.set(x, -0.25, z);
    group.add(w);
    wheels.push(w);
  }

  // Headlights and brake lights
  const headMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
  const brakeMat = new THREE.MeshBasicMaterial({ color: 0xff1030 });
  for (const x of [-0.7, 0.7]) {
    const h = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.12, 0.05), headMat);
    h.position.set(x, 0.15, 2.02);
    group.add(h);
    const b = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.12, 0.05), brakeMat);
    b.position.set(x, 0.15, -2.02);
    group.add(b);
  }

  // Neon underglow
  const glow = new THREE.Mesh(
    new THREE.PlaneGeometry(2.4, 4.4),
    new THREE.MeshBasicMaterial({ color: underglow, transparent: true, opacity: 0.45, side: THREE.DoubleSide })
  );
  glow.rotation.x = -Math.PI / 2;
  glow.position.y = -0.46;
  group.add(glow);

  return { group, wheels, brakeMat, glow };
}
