<?php
/** NEON RUSH - Achievements: the full list, with the ones this player has earned. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();
$stmt = nr_db()->prepare(
    'SELECT a.title, a.description, a.xp_reward, pa.earned_at
     FROM achievements a
     LEFT JOIN player_achievements pa ON pa.achievement_id = a.id AND pa.user_id = :u
     ORDER BY a.id'
);
$stmt->execute([':u' => $user['id']]);
$rows = $stmt->fetchAll();

$pageTitle = 'Achievements';
$bodyClass = 'page-achievements';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container">
  <section class="glass panel">
    <h2>Achievements</h2>
    <div class="card-list">
      <?php foreach ($rows as $r): $earned = !empty($r['earned_at']); ?>
        <div class="card-item <?= $earned ? 'is-selected' : 'is-locked' ?>">
          <div>
            <strong><?= nr_e($r['title']) ?></strong>
            <div class="note"><?= nr_e($r['description']) ?></div>
          </div>
          <span class="badge <?= $earned ? 'badge--ok' : '' ?>"><?= $earned ? 'Earned' : '+' . (int) $r['xp_reward'] . ' XP' ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="note" style="margin-top:14px">Drift King is listed but not yet awarded: drift tracking is not built in this version.</p>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
