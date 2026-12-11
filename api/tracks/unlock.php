<?php
/**
 * POST /api/tracks/unlock.php - spends credits to unlock a track.
 * Cost comes from the database; a row lock stops double-spending.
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

$code = (string) ($in['track'] ?? '');
$pdo = nr_db();

try {
    $pdo->beginTransaction();

    $trk = $pdo->prepare('SELECT id, name, unlock_cost FROM tracks WHERE code = :c FOR UPDATE');
    $trk->execute([':c' => $code]);
    $track = $trk->fetch();
    if (!$track) {
        $pdo->rollBack();
        nr_json(404, ['ok' => false, 'error' => 'Unknown track.']);
    }

    $has = $pdo->prepare('SELECT 1 FROM player_tracks WHERE user_id = :u AND track_id = :t');
    $has->execute([':u' => $user['id'], ':t' => $track['id']]);
    if ((int) $track['unlock_cost'] === 0 || $has->fetch()) {
        $pdo->rollBack();
        nr_json(409, ['ok' => false, 'error' => 'You already have this track.']);
    }

    $wallet = $pdo->prepare('SELECT rewards FROM player_profiles WHERE user_id = :u FOR UPDATE');
    $wallet->execute([':u' => $user['id']]);
    $credits = (int) $wallet->fetchColumn();
    $cost = (int) $track['unlock_cost'];
    if ($credits < $cost) {
        $pdo->rollBack();
        nr_json(402, ['ok' => false, 'error' => "Not enough credits. You need {$cost} and have {$credits}."]);
    }

    $pdo->prepare('UPDATE player_profiles SET rewards = rewards - :c WHERE user_id = :u')
        ->execute([':c' => $cost, ':u' => $user['id']]);
    $pdo->prepare('INSERT INTO player_tracks (user_id, track_id) VALUES (:u, :t)')
        ->execute([':u' => $user['id'], ':t' => $track['id']]);

    $pdo->commit();
    nr_json(200, ['ok' => true, 'message' => $track['name'] . ' unlocked!', 'credits_left' => $credits - $cost]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[NEON RUSH] track unlock: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Could not unlock. Please try again.']);
}
