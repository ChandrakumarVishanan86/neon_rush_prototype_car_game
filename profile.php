<?php
/** NEON RUSH - Player profile: account details, progression, unlocked cars, recent races. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();
$pdo = nr_db();

$prof = $pdo->prepare(
    'SELECT u.created_at, p.level, p.xp, p.rewards, s.total_races, s.wins, s.losses, s.best_lap_ms, s.total_distance_m
     FROM users u
     JOIN player_profiles p ON p.user_id = u.id
     JOIN player_statistics s ON s.user_id = u.id
     WHERE u.id = :u'
);
$prof->execute([':u' => $user['id']]);
$p = $prof->fetch() ?: [];

$cars = $pdo->prepare(
    'SELECT v.name FROM player_vehicles pv JOIN vehicles v ON v.id = pv.vehicle_id WHERE pv.user_id = :u ORDER BY v.id'
);
$cars->execute([':u' => $user['id']]);
$carNames = array_column($cars->fetchAll(), 'name');

$recent = $pdo->prepare(
    'SELECT ra.finished_at, t.name AS track, rr.position, rr.total_time_ms
     FROM race_results rr
     JOIN races ra ON ra.id = rr.race_id
     JOIN tracks t ON t.id = ra.track_id
     WHERE rr.user_id = :u ORDER BY ra.id DESC LIMIT 10'
);
$recent->execute([':u' => $user['id']]);
$races = $recent->fetchAll();

function nr_fmt_total(int $ms): string {
    return sprintf('%02d:%02d.%03d', intdiv($ms, 60000), intdiv($ms % 60000, 1000), $ms % 1000);
}

$pageTitle = 'Profile';
$bodyClass = 'page-profile';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container">
  <div class="grid-2">
    <section class="glass panel">
      <h2>Racer</h2>
      <p style="font-size:22px;margin:0"><?= nr_e($user['full_name']) ?></p>
      <p class="note">@<?= nr_e($user['username']) ?> · <?= nr_e($user['email']) ?></p>
      <p class="note">Joined <?= nr_e(substr((string) ($p['created_at'] ?? ''), 0, 10)) ?></p>
      <div class="stat-grid" style="margin-top:14px">
        <div class="glass stat"><div class="value"><?= (int) ($p['level'] ?? 1) ?></div><div class="label">Level</div></div>
        <div class="glass stat"><div class="value"><?= number_format((int) ($p['xp'] ?? 0)) ?></div><div class="label">XP</div></div>
        <div class="glass stat"><div class="value"><?= (int) ($p['total_races'] ?? 0) ?></div><div class="label">Races</div></div>
        <div class="glass stat"><div class="value"><?= (int) ($p['wins'] ?? 0) ?></div><div class="label">Wins</div></div>
        <div class="glass stat"><div class="value"><?= (int) ($p['losses'] ?? 0) ?></div><div class="label">Losses</div></div>
        <div class="glass stat"><div class="value"><?= !empty($p['best_lap_ms']) ? nr_fmt_total((int) $p['best_lap_ms']) : '--' ?></div><div class="label">Best lap</div></div>
      </div>
    </section>

    <section class="glass panel">
      <h2>Unlocked cars</h2>
      <ul class="note" style="padding-left:18px">
        <?php foreach ($carNames as $name): ?><li><?= nr_e($name) ?></li><?php endforeach; ?>
      </ul>
      <h2 style="margin-top:18px">Recent races</h2>
      <?php if (!$races): ?>
        <p class="note">No races yet.</p>
      <?php else: ?>
        <table class="table">
          <thead><tr><th>Track</th><th>Pos</th><th>Time</th></tr></thead>
          <tbody>
            <?php foreach ($races as $r): ?>
              <tr><td><?= nr_e($r['track']) ?></td><td><?= (int) $r['position'] ?></td><td><?= nr_fmt_total((int) $r['total_time_ms']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
