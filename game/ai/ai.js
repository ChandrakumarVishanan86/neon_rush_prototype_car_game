// NEON RUSH - AI driver. Follows the track centreline with a look-ahead point,
// and slightly avoids cars that are very close in front of it.
const DIFFICULTY = {
  easy:   { topSpeed: 38, lookAhead: 14, aggression: 0.85 },
  medium: { topSpeed: 46, lookAhead: 18, aggression: 0.95 },
  hard:   { topSpeed: 54, lookAhead: 22, aggression: 1.05 },
};

export function createAiDriver(samples, difficulty = 'medium', startIndex = 0) {
  const cfg = DIFFICULTY[difficulty] || DIFFICULTY.medium;
  return {
    cfg,
    index: startIndex,
    /** Returns steering (-1..1) and throttle/brake for the given car position & heading. */
    think(pos, heading, speed, others, dt) {
      // Advance nearest-sample index forward only (never jump back across the lap)
      let best = this.index, bestD = Infinity;
      for (let i = this.index - 4; i <= this.index + 12; i++) {
        const idx = ((i % samples.length) + samples.length) % samples.length;
        const s = samples[idx];
        const d = (s.x - pos.x) ** 2 + (s.z - pos.z) ** 2;
        if (d < bestD) { bestD = d; best = idx; }
      }
      this.index = best;

      const target = samples[(best + cfg.lookAhead) % samples.length];
      const dx = target.x - pos.x, dz = target.z - pos.z;
      const desired = Math.atan2(dx, dz);
      let diff = desired - heading;
      while (diff > Math.PI) diff -= 2 * Math.PI;
      while (diff < -Math.PI) diff += 2 * Math.PI;

      let steer = Math.max(-1, Math.min(1, diff * 2.2));

      // Basic avoidance: if a car is close ahead and slightly to one side, steer away
      for (const o of others) {
        const ox = o.x - pos.x, oz = o.z - pos.z;
        const dist = Math.hypot(ox, oz);
        if (dist < 6 && dist > 0.1) {
          const ahead = ox * Math.sin(heading) + oz * Math.cos(heading);
          if (ahead > 0) {
            const side = ox * Math.cos(heading) - oz * Math.sin(heading);
            steer += side > 0 ? -0.4 : 0.4;
          }
        }
      }
      steer = Math.max(-1, Math.min(1, steer));

      const corneringLimit = Math.max(18, cfg.topSpeed - Math.abs(diff) * 14);
      const throttle = speed < corneringLimit * cfg.aggression;
      const brake = speed > corneringLimit + 6;
      return { steer, throttle, brake, handbrake: false, nitro: false };
    },
  };
}
