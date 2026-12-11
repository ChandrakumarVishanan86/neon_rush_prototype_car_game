<?php
/** NEON RUSH - race screen (Quick Race on Neon City). Requires login. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();

// Track must exist and be free or unlocked by this player; otherwise send them to Track Select.
$requestedTrack = (string) ($_GET['track'] ?? 'neon_city');
$trackCheck = nr_db()->prepare(
    'SELECT t.code, t.unlock_cost,
            (SELECT COUNT(*) FROM player_tracks pt WHERE pt.track_id = t.id AND pt.user_id = :u) AS owned
     FROM tracks t WHERE t.code = :c'
);
$trackCheck->execute([':u' => $user['id'], ':c' => $requestedTrack]);
$trackRow = $trackCheck->fetch();
if (!$trackRow || ((int) $trackRow['unlock_cost'] > 0 && !(int) $trackRow['owned'])) {
    header('Location: tracks.php');
    exit;
}

$pageTitle = 'Race';
$bodyClass = 'page-race';
require __DIR__ . '/includes/header.php';
?>
<div class="race-root">
  <canvas id="race-canvas" aria-label="Race view"></canvas>

  <div class="hud" id="hud">
    <div class="hud__top">
      <div class="hud__pill glass" id="hud-lap">LAP 1 / 2</div>
      <div class="hud__pill glass" id="hud-time">00:00.00</div>
      <div class="hud__pill glass" id="hud-pos">1 / 4</div>
      <div class="hud__pill glass" id="hud-mode">Quick Race</div>
    </div>

    <div class="hud__speed glass">
      <span id="hud-speed">0</span><small>KM/H</small>
      <div class="nitro"><div class="nitro__fill" id="hud-nitro"></div></div>
    </div>

    <div class="hud__countdown display" id="hud-countdown">3</div>

    <div class="touch" id="touch-controls">
      <div class="touch__steer">
        <button type="button" class="touch__btn" data-control="left" aria-label="Steer left">&#9664;</button>
        <button type="button" class="touch__btn" data-control="right" aria-label="Steer right">&#9654;</button>
      </div>
      <div class="touch__pedals">
        <button type="button" class="touch__btn touch__btn--brake" data-control="brake" aria-label="Brake">BRAKE</button>
        <button type="button" class="touch__btn" data-control="handbrake" aria-label="Handbrake">HB</button>
        <button type="button" class="touch__btn touch__btn--nitro" data-control="nitro" aria-label="Nitro">NITRO</button>
        <button type="button" class="touch__btn touch__btn--gas" data-control="accel" aria-label="Accelerate">GAS</button>
      </div>
    </div>

    <div class="pause hidden glass" id="pause-menu" role="dialog" aria-modal="true" aria-label="Paused">
      <h2 class="display">Paused</h2>
      <button type="button" class="btn btn--block" id="btn-resume">Resume</button>
      <button type="button" class="btn btn--block" id="btn-restart">Restart</button>
      <a class="btn btn--block" href="dashboard.php">Return to menu</a>
    </div>

    <div class="result hidden glass" id="result-panel" role="dialog" aria-modal="true" aria-label="Race results">
      <h2 class="display" id="result-title">Race complete</h2>
      <p id="result-summary"></p>
      <div id="result-status" style="color:var(--muted)"></div>
      <button type="button" class="btn btn--block" id="btn-again">Race again</button>
      <a class="btn btn--block" href="dashboard.php">Main menu</a>
    </div>
  </div>
</div>

<?php
// Race settings come from the database, never from the browser's own storage.
$settingsStmt = nr_db()->prepare('SELECT music_volume, sfx_volume, graphics_quality FROM player_settings WHERE user_id = :u');
$settingsStmt->execute([':u' => $user['id']]);
$settings = $settingsStmt->fetch() ?: ['music_volume' => 70, 'sfx_volume' => 80, 'graphics_quality' => 'medium'];

$custStmt = nr_db()->prepare(
    'SELECT c.paint_color, c.underglow_color FROM saved_customizations c
     JOIN vehicles v ON v.id = c.vehicle_id WHERE c.user_id = :u AND v.code = :code'
);
$custStmt->execute([':u' => $user['id'], ':code' => 'volt_gt']);
$paint = $custStmt->fetch() ?: ['paint_color' => '#00e5ff', 'underglow_color' => '#ff00aa'];

$raceConfig = [
    'track' => $trackRow['code'],
    'sfxVolume' => (int) $settings['sfx_volume'],
    'musicVolume' => (int) $settings['music_volume'],
    'quality' => $settings['graphics_quality'],
    'vehicle' => ['code' => 'volt_gt', 'paint' => $paint['paint_color'], 'underglow' => $paint['underglow_color']],
];
?>
<?php require __DIR__ . '/includes/footer.php'; ?>
<script>window.NR_RACE = <?= json_encode($raceConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script type="module" src="assets/js/game-main.js"></script>
