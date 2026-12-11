<?php
/**
 * POST /api/vehicles/save_customization.php
 * Saves paint, underglow, wheels, spoiler, body kit, decal for an owned vehicle.
 * Every value is checked against an allow-list; unknown values are rejected.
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

const NR_OPTIONS = [
    'wheel_style' => ['standard', 'sport', 'turbo', 'mesh'],
    'spoiler'     => ['none', 'lip', 'wing'],
    'body_kit'    => ['stock', 'street', 'track'],
    'decal'       => ['none', 'stripes', 'bolt', 'lightning'],
];

$vehicleCode = (string) ($in['vehicle'] ?? '');
$paint = strtolower((string) ($in['paint_color'] ?? ''));
$glow = strtolower((string) ($in['underglow_color'] ?? ''));

$errors = [];
if (!preg_match('/^#[0-9a-f]{6}$/', $paint)) $errors['paint_color'] = 'Invalid paint colour.';
if (!preg_match('/^#[0-9a-f]{6}$/', $glow)) $errors['underglow_color'] = 'Invalid underglow colour.';
$values = [];
foreach (NR_OPTIONS as $field => $allowed) {
    $v = (string) ($in[$field] ?? '');
    if (!in_array($v, $allowed, true)) {
        $errors[$field] = 'Option not available.';
    }
    $values[$field] = $v;
}
if ($errors) {
    nr_json(422, ['ok' => false, 'error' => 'Customization rejected.', 'fields' => $errors]);
}

try {
    $pdo = nr_db();
    $veh = $pdo->prepare(
        'SELECT v.id FROM vehicles v JOIN player_vehicles pv ON pv.vehicle_id = v.id
         WHERE v.code = :c AND pv.user_id = :u'
    );
    $veh->execute([':c' => $vehicleCode, ':u' => $user['id']]);
    $row = $veh->fetch();
    if (!$row) {
        nr_json(403, ['ok' => false, 'error' => 'You do not own that vehicle.']);
    }

    $pdo->prepare(
        'INSERT INTO saved_customizations
           (user_id, vehicle_id, paint_color, underglow_color, wheel_style, spoiler, body_kit, decal)
         VALUES (:u, :v, :p, :g, :w, :s, :b, :d)
         ON DUPLICATE KEY UPDATE paint_color = VALUES(paint_color), underglow_color = VALUES(underglow_color),
           wheel_style = VALUES(wheel_style), spoiler = VALUES(spoiler), body_kit = VALUES(body_kit), decal = VALUES(decal)'
    )->execute([
        ':u' => $user['id'], ':v' => $row['id'], ':p' => $paint, ':g' => $glow,
        ':w' => $values['wheel_style'], ':s' => $values['spoiler'], ':b' => $values['body_kit'], ':d' => $values['decal'],
    ]);

    nr_json(200, ['ok' => true, 'message' => 'Customization saved.']);
} catch (RuntimeException $e) {
    nr_json(503, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[NEON RUSH] save customization: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Could not save. Please try again.']);
}
