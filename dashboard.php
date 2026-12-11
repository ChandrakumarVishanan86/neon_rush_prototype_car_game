<?php
/** NEON RUSH - main menu: animated 3D backdrop, quick stats from MySQL, and the menu grid. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();

$stmt = nr_db()->prepare(
    'SELECT p.level, p.xp, s.total_races, s.wins, s.best_lap_ms
     FROM player_profiles p JOIN player_statistics s ON s.user_id = p.user_id
     WHERE p.user_id = :id'
);
$stmt->execute([':id' => $user['id']]);
$stats = $stmt->fetch() ?: ['level' => 1, 'xp' => 0, 'total_races' => 0, 'wins' => 0, 'best_lap_ms' => null];

$bestLap = $stats['best_lap_ms']
    ? sprintf('%02d:%02d.%03d', intdiv((int) $stats['best_lap_ms'], 60000), intdiv(((int) $stats['best_lap_ms']) % 60000, 1000), ((int) $stats['best_lap_ms']) % 1000)
    : '--:--.---';

$musicStmt = nr_db()->prepare('SELECT music_volume FROM player_settings WHERE user_id = :u');
$musicStmt->execute([':u' => $user['id']]);
$musicVolume = (int) ($musicStmt->fetchColumn() ?: 70);

$pageTitle = 'Main Menu';
$bodyClass = 'page-dashboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<div class="bg-grid" aria-hidden="true"></div>
<canvas id="bg-canvas" aria-hidden="true"></canvas>

<main class="container">
  <h2 class="display">Welcome, <?= nr_e($user['full_name']) ?></h2>
  <p class="note">@<?= nr_e($user['username']) ?></p>

  <section class="menu-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin:22px 0">
    <a class="btn" href="game.php">Play · Quick Race</a>
    <a class="btn" href="game.php?mode=time_trial">Time Trial</a>
    <a class="btn" href="game.php?mode=practice">Practice</a>
    <a class="btn" href="garage.php">Garage</a>
    <a class="btn" href="tracks.php">Track Select</a>
    <a class="btn" href="leaderboard.php">Leaderboard</a>
    <a class="btn" href="achievements.php">Achievements</a>
    <a class="btn" href="profile.php">Player Profile</a>
    <a class="btn" href="settings.php">Settings</a>
    <button class="btn" type="button" data-logout>Exit / Logout</button>
  </section>

  <section class="stat-grid">
    <div class="glass stat"><div class="value"><?= (int) $stats['level'] ?></div><div class="label">Level</div></div>
    <div class="glass stat"><div class="value"><?= number_format((int) $stats['xp']) ?></div><div class="label">XP</div></div>
    <div class="glass stat"><div class="value"><?= (int) $stats['total_races'] ?></div><div class="label">Races</div></div>
    <div class="glass stat"><div class="value"><?= (int) $stats['wins'] ?></div><div class="label">Wins</div></div>
    <div class="glass stat"><div class="value"><?= $bestLap ?></div><div class="label">Best lap</div></div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
<script type="module">
  import { mountBackdrop } from './game/scenes/backdrop.js';
  import { music } from './game/audio/music.js';
  mountBackdrop(document.getElementById('bg-canvas'));
  music.setVolume(<?= json_encode($musicVolume / 100 * 0.5) ?>);
  music.startOnGesture();
</script>
