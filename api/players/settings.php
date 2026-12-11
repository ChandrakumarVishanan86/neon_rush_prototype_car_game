<?php
/**
 * POST /api/players/settings.php
 * Saves music / SFX volume, graphics quality and control scheme for the signed-in player.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

nr_session_start();
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    nr_json(405, ['ok' => false, 'error' => 'Method not allowed.']);
}
$user = nr_require_api_login();
$in = nr_input();
if (!nr_verify_csrf($in['csrf_token'] ?? null)) {
    nr_json(419, ['ok' => false, 'error' => 'Session expired. Please reload.']);
}

$music = filter_var($in['music_volume'] ?? null, FILTER_VALIDATE_INT);
$sfx = filter_var($in['sfx_volume'] ?? null, FILTER_VALIDATE_INT);
$quality = (string) ($in['graphics_quality'] ?? '');
$controls = (string) ($in['control_scheme'] ?? '');

$errors = [];
if ($music === false || $music < 0 || $music > 100) $errors['music_volume'] = 'Use 0-100.';
if ($sfx === false || $sfx < 0 || $sfx > 100) $errors['sfx_volume'] = 'Use 0-100.';
if (!in_array($quality, ['low', 'medium', 'high'], true)) $errors['graphics_quality'] = 'Invalid quality.';
if (!in_array($controls, ['keyboard', 'touch', 'auto'], true)) $errors['control_scheme'] = 'Invalid control scheme.';
if ($errors) {
    nr_json(422, ['ok' => false, 'error' => 'Settings rejected.', 'fields' => $errors]);
}

try {
    nr_db()->prepare(
        'INSERT INTO player_settings (user_id, music_volume, sfx_volume, graphics_quality, control_scheme)
         VALUES (:u, :m, :s, :q, :c)
         ON DUPLICATE KEY UPDATE music_volume = VALUES(music_volume), sfx_volume = VALUES(sfx_volume),
           graphics_quality = VALUES(graphics_quality), control_scheme = VALUES(control_scheme)'
    )->execute([':u' => $user['id'], ':m' => $music, ':s' => $sfx, ':q' => $quality, ':c' => $controls]);

    nr_json(200, ['ok' => true, 'message' => 'Settings saved.']);
} catch (RuntimeException $e) {
    nr_json(503, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[NEON RUSH] settings: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Could not save settings.']);
}
