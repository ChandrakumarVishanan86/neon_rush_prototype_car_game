<?php
/**
 * POST /api/vehicles/unlock.php
 * Spends credits (player_profiles.rewards) to unlock a vehicle.
 * The cost is read from the database, never from the browser. A row lock stops double-spending.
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

$code = (string) ($in['vehicle'] ?? '');
$pdo = nr_db();

try {
    $pdo->beginTransaction();

    $veh = $pdo->prepare('SELECT id, name, unlock_cost FROM vehicles WHERE code = :c FOR UPDATE');
    $veh->execute([':c' => $code]);
    $vehicle = $veh->fetch();
    if (!$vehicle) {
        $pdo->rollBack();
        nr_json(404, ['ok' => false, 'error' => 'Unknown vehicle.']);
    }

    $owned = $pdo->prepare('SELECT 1 FROM player_vehicles WHERE user_id = :u AND vehicle_id = :v');
    $owned->execute([':u' => $user['id'], ':v' => $vehicle['id']]);
    if ($owned->fetch()) {
        $pdo->rollBack();
        nr_json(409, ['ok' => false, 'error' => 'You already own this car.']);
    }

    $wallet = $pdo->prepare('SELECT rewards FROM player_profiles WHERE user_id = :u FOR UPDATE');
    $wallet->execute([':u' => $user['id']]);
    $credits = (int) $wallet->fetchColumn();
    $cost = (int) $vehicle['unlock_cost'];
    if ($credits < $cost) {
        $pdo->rollBack();
        nr_json(402, ['ok' => false, 'error' => "Not enough credits. You need {$cost} and have {$credits}."]);
    }

    $pdo->prepare('UPDATE player_profiles SET rewards = rewards - :c WHERE user_id = :u')
        ->execute([':c' => $cost, ':u' => $user['id']]);
    $pdo->prepare('INSERT INTO player_vehicles (user_id, vehicle_id) VALUES (:u, :v)')
        ->execute([':u' => $user['id'], ':v' => $vehicle['id']]);

    $pdo->commit();
    nr_json(200, ['ok' => true, 'message' => $vehicle['name'] . ' unlocked!', 'credits_left' => $credits - $cost]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[NEON RUSH] unlock: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Could not unlock. Please try again.']);
}
