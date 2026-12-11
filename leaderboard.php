<?php
/** NEON RUSH - Leaderboard: fastest lap on Neon City and most wins, from real race results. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();
$pdo = nr_db();

$tracks = $pdo->query('SELECT code, name FROM tracks ORDER BY id')->fetchAll();
$selected = (string) ($_GET['track'] ?? 'neon_city');
$trackName = 'Neon City';
foreach ($tracks as $t) {
    if ($t['code'] === $selected) { $trackName = $t['name']; break; }
}
$selected = in_array($selected, array_column($tracks, 'code'), true) ? $selected : 'neon_city';

$fastStmt = $pdo->prepare(
    'SELECT u.username, MIN(r.best_lap_ms) AS best_lap_ms
     FROM race_results r
     JOIN users u ON u.id = r.user_id
     JOIN races ra ON ra.id = r.race_id
     JOIN tracks t ON t.id = ra.track_id AND t.code = :track
     WHERE r.best_lap_ms IS NOT NULL
     GROUP BY u.id, u.username
     ORDER BY best_lap_ms ASC
     LIMIT 20'
);
$fastStmt->execute([':track' => $selected]);
$fastest = $fastStmt->fetchAll();

$wins = $pdo->query(
    'SELECT u.username, s.wins, s.total_races
     FROM player_statistics s JOIN users u ON u.id = s.user_id
     WHERE s.total_races > 0
     ORDER BY s.wins DESC, s.total_races ASC
     LIMIT 20'
)->fetchAll();

function nr_fmt_ms(?int $ms): string {
    if ($ms === null) return '--:--.---';
    return sprintf('%02d:%02d.%03d', intdiv($ms, 60000), intdiv($ms % 60000, 1000), $ms % 1000);
}

$pageTitle = 'Leaderboard';
$bodyClass = 'page-leaderboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container">
  <div class="grid-2">
    <section class="glass panel">
      <h2>Fastest lap · <?= nr_e($trackName) ?></h2>
      <p class="note">
        <?php foreach ($tracks as $t): ?>
          <a href="leaderboard.php?track=<?= nr_e($t['code']) ?>"><?= nr_e($t['name']) ?></a> &nbsp;
        <?php endforeach; ?>
      </p>
      <?php if (!$fastest): ?>
        <p class="note">No laps recorded yet. Finish a race to appear here.</p>
      <?php else: ?>
        <table class="table">
          <thead><tr><th>#</th><th>Racer</th><th>Best lap</th></tr></thead>
          <tbody>
            <?php foreach ($fastest as $i => $row): ?>
              <tr><td><?= $i + 1 ?></td><td><?= nr_e($row['username']) ?></td><td><?= nr_fmt_ms((int) $row['best_lap_ms']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <section class="glass panel">
      <h2>Most wins</h2>
      <?php if (!$wins): ?>
        <p class="note">No races finished yet.</p>
      <?php else: ?>
        <table class="table">
          <thead><tr><th>#</th><th>Racer</th><th>Wins</th><th>Races</th></tr></thead>
          <tbody>
            <?php foreach ($wins as $i => $row): ?>
              <tr><td><?= $i + 1 ?></td><td><?= nr_e($row['username']) ?></td><td><?= (int) $row['wins'] ?></td><td><?= (int) $row['total_races'] ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
