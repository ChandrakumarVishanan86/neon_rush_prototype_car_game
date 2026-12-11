// NEON RUSH - track definitions. Each track is a closed loop of control points (x, z).
// `theme` controls the look only; physics and lap rules are the same for every track.
export const TRACKS = {
  neon_city: {
    name: 'Neon City', laps: 2, width: 16, theme: 'city',
    fog: [0x05060d, 90, 340], ground: 0x07080f, edge: [0x00e5ff, 0xff00aa],
    points: [
      [0, 0], [60, 0], [95, 20], [100, 60], [80, 95], [40, 100], [0, 100],
      [-40, 100], [-80, 95], [-100, 60], [-95, 20], [-60, 0],
    ],
  },
  mountain_drift: {
    name: 'Mountain Drift', laps: 2, width: 15, theme: 'mountain',
    fog: [0x0a0c18, 80, 300], ground: 0x1a1d14, edge: [0xffb800, 0xff6a00],
    points: [
      [0, 0], [70, -10], [120, 10], [110, 60], [70, 70], [60, 110], [10, 120],
      [-30, 90], [-20, 50], [-70, 40], [-110, 70], [-120, 20], [-90, -20], [-40, -30],
    ],
  },
  desert_storm: {
    name: 'Desert Storm', laps: 2, width: 20, theme: 'desert',
    fog: [0x2a1d10, 120, 420], ground: 0x6b4d2a, edge: [0xffd27a, 0xff8a3d],
    points: [
      [0, 0], [150, -20], [260, 30], [280, 150], [200, 240], [60, 260], [-80, 230],
      [-200, 160], [-230, 40], [-170, -60], [-60, -110],
    ],
  },
  cyber_highway: {
    name: 'Cyber Highway', laps: 2, width: 22, theme: 'highway',
    fog: [0x04030f, 110, 380], ground: 0x0a0a16, edge: [0x3dffb0, 0x7b2cff],
    points: [
      [0, 0], [120, 0], [170, 40], [170, 120], [120, 160], [0, 160], [-120, 160],
      [-170, 120], [-170, 40], [-120, 0], [-60, -10],
    ],
  },
};

export const TRACK_CODES = Object.keys(TRACKS);

/** Polyline length of the control points, in metres (lower bound of the true curve). */
export function polylineLength(points) {
  let total = 0;
  for (let i = 0; i < points.length; i++) {
    const a = points[i], b = points[(i + 1) % points.length];
    total += Math.hypot(b[0] - a[0], b[1] - a[1]);
  }
  return total;
}
