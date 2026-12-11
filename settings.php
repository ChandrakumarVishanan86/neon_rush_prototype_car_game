<?php
/** NEON RUSH - Settings: music and SFX volume, graphics quality, control scheme. Saved to the database. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();
$stmt = nr_db()->prepare('SELECT music_volume, sfx_volume, graphics_quality, control_scheme FROM player_settings WHERE user_id = :u');
$stmt->execute([':u' => $user['id']]);
$s = $stmt->fetch() ?: ['music_volume' => 70, 'sfx_volume' => 80, 'graphics_quality' => 'medium', 'control_scheme' => 'auto'];

$pageTitle = 'Settings';
$bodyClass = 'page-settings';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container">
  <section class="glass panel" style="max-width:560px;margin:0 auto">
    <h2>Settings</h2>
    <form id="settings-form" novalidate>
      <div class="form-row">
        <label for="music_volume">Music volume: <span id="music-out"><?= (int) $s['music_volume'] ?></span></label>
        <input id="music_volume" name="music_volume" type="range" min="0" max="100" value="<?= (int) $s['music_volume'] ?>">
      </div>
      <div class="form-row">
        <label for="sfx_volume">Sound effects: <span id="sfx-out"><?= (int) $s['sfx_volume'] ?></span></label>
        <input id="sfx_volume" name="sfx_volume" type="range" min="0" max="100" value="<?= (int) $s['sfx_volume'] ?>">
      </div>
      <div class="form-row">
        <label for="graphics_quality">Graphics quality</label>
        <select id="graphics_quality" name="graphics_quality">
          <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $v => $l): ?>
            <option value="<?= $v ?>" <?= $s['graphics_quality'] === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <label for="control_scheme">Controls</label>
        <select id="control_scheme" name="control_scheme">
          <?php foreach (['auto' => 'Automatic (detect touch)', 'keyboard' => 'Keyboard', 'touch' => 'Touch buttons'] as $v => $l): ?>
            <option value="<?= $v ?>" <?= $s['control_scheme'] === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn--block" id="save-settings">Save settings</button>
      <div class="status" id="settings-status" role="status"></div>
    </form>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
<script src="assets/js/settings.js"></script>
