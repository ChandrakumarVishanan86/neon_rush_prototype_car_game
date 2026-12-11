<?php
/** NEON RUSH - Track select: free tracks, unlockable tracks (credits), and the race link. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();
$pdo = nr_db();

$stmt = $pdo->prepare(
    'SELECT t.code, t.name, t.environment, t.laps, t.lap_length_m, t.unlock_cost,
            (SELECT COUNT(*) FROM player_tracks pt WHERE pt.track_id = t.id AND pt.user_id = :u) AS owned
     FROM tracks t ORDER BY t.id'
);
$stmt->execute([':u' => $user['id']]);
$tracks = $stmt->fetchAll();

$walletStmt = $pdo->prepare('SELECT rewards FROM player_profiles WHERE user_id = :u');
$walletStmt->execute([':u' => $user['id']]);
$credits = (int) $walletStmt->fetchColumn();

$pageTitle = 'Tracks';
$bodyClass = 'page-tracks';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container">
  <section class="glass panel">
    <h2>Track select <span class="badge" style="float:right">Credits: <span id="credits"><?= number_format($credits) ?></span></span></h2>
    <div class="card-list">
      <?php foreach ($tracks as $t):
        $owned = (int) $t['unlock_cost'] === 0 || (int) $t['owned'] > 0; ?>
        <div class="card-item <?= $owned ? '' : 'is-locked' ?>" data-track="<?= nr_e($t['code']) ?>">
          <div>
            <strong><?= nr_e($t['name']) ?></strong>
            <div class="note"><?= nr_e(ucfirst($t['environment'])) ?> · <?= (int) $t['laps'] ?> laps · <?= number_format((int) $t['lap_length_m']) ?> m per lap</div>
          </div>
          <?php if ($owned): ?>
            <a class="btn" href="game.php?track=<?= nr_e($t['code']) ?>">Race</a>
          <?php else: ?>
            <button type="button" class="btn" data-unlock="<?= nr_e($t['code']) ?>" data-cost="<?= (int) $t['unlock_cost'] ?>"
              <?= $credits < (int) $t['unlock_cost'] ? 'disabled' : '' ?>>
              <?= $credits < (int) $t['unlock_cost'] ? 'Need ' . number_format((int) $t['unlock_cost']) . ' cr' : 'Unlock · ' . number_format((int) $t['unlock_cost']) . ' cr' ?>
            </button>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="status" id="track-status" role="status"></p>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
<script src="assets/js/tracks.js"></script>
