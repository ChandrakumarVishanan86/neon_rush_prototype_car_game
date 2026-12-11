<?php
/**
 * POST /api/races/submit.php
 * The browser reports a finished race. The server re-checks everything it can
 * (ownership, lap count, plausible lap times, distance) before saving or granting XP.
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
    nr_json(419, ['ok' => false, 'error' => 'Session expired. Please reload the race.']);
}

// Track rules (lap length, minimum lap, laps, unlock cost) come from the tracks table.
// The browser sends only lap times, never XP or rewards.
const NR_MAX_TOP_SPEED_MS = 70;     // generous ceiling incl. nitro
const NR_XP_WIN = 250;
const NR_XP_PER_LAP = 60;
const NR_XP_POSITION = [1 => 150, 2 => 90, 3 => 50];
const NR_DIFFICULTY = ['easy', 'medium', 'hard'];

$trackCode = (string) ($in['track'] ?? '');
$vehicleCode = (string) ($in['vehicle'] ?? '');
$mode = (string) ($in['mode'] ?? 'quick');
$difficulty = (string) ($in['ai_difficulty'] ?? '');
$position = filter_var($in['position'] ?? null, FILTER_VALIDATE_INT);
$opponents = filter_var($in['opponents'] ?? null, FILTER_VALIDATE_INT);
if ($mode === 'time_trial') { $opponents = 0; }
$distance = filter_var($in['distance_m'] ?? null, FILTER_VALIDATE_INT);
$laps = $in['laps'] ?? null;

$errors = [];
if ($trackCode === '') $errors['track'] = 'Unknown track.';
if (!in_array($mode, ['quick', 'time_trial'], true)) $errors['mode'] = 'Unknown mode.';
if ($mode === 'quick' && !in_array($difficulty, NR_DIFFICULTY, true)) $errors['ai_difficulty'] = 'Unknown difficulty.';
if ($mode === 'time_trial' && ($opponents !== 0 || $position !== 1)) $errors['mode'] = 'Time trial has no rivals.';
if ($position === false || $position === null) $errors['position'] = 'Invalid position.';
if ($opponents === false || $opponents === null || $opponents < 0 || $opponents > 7) $errors['opponents'] = 'Invalid opponent count.';
if (!is_array($laps) || count($laps) < 1 || count($laps) > 10) $errors['laps'] = 'Invalid lap list.';
if ($errors) {
    nr_json(422, ['ok' => false, 'error' => 'Race data rejected.', 'fields' => $errors]);
}

try {
    $pdo = nr_db();

    $trackStmt = $pdo->prepare(
        'SELECT t.id, t.laps, t.lap_length_m, t.min_lap_ms, t.unlock_cost,
                (SELECT COUNT(*) FROM player_tracks pt WHERE pt.track_id = t.id AND pt.user_id = :u) AS owned
         FROM tracks t WHERE t.code = :c'
    );
    $trackStmt->execute([':c' => $trackCode, ':u' => $user['id']]);
    $track = $trackStmt->fetch();
    if (!$track) {
        nr_json(422, ['ok' => false, 'error' => 'Unknown track.']);
    }
    if ((int) $track['unlock_cost'] > 0 && !(int) $track['owned']) {
        nr_json(403, ['ok' => false, 'error' => 'Track is locked.']);
    }

    $vehStmt = $pdo->prepare(
        'SELECT v.id FROM vehicles v JOIN player_vehicles pv ON pv.vehicle_id = v.id
         WHERE v.code = :c AND pv.user_id = :u'
    );
    $vehStmt->execute([':c' => $vehicleCode, ':u' => $user['id']]);
    $vehicle = $vehStmt->fetch();
    if (!$vehicle) {
        nr_json(403, ['ok' => false, 'error' => 'You do not own that vehicle.']);
    }

    // Lap validation
    $rules = ['lap_length_m' => (int) $track['lap_length_m'], 'min_lap_ms' => (int) $track['min_lap_ms']];
    $lapCount = (int) $track['laps'];
    if (count($laps) !== $lapCount) {
        nr_json(422, ['ok' => false, 'error' => 'Lap count does not match the track.']);
    }
    $lapTimes = [];
    foreach ($laps as $ms) {
        $v = filter_var($ms, FILTER_VALIDATE_INT);
        if ($v === false || $v < $rules['min_lap_ms'] || $v > 600000) {
            nr_json(422, ['ok' => false, 'error' => 'A lap time is outside the allowed range.']);
        }
        $lapTimes[] = $v;
    }
    $total = array_sum($lapTimes);
    $reportedTotal = filter_var($in['total_ms'] ?? null, FILTER_VALIDATE_INT);
    if ($reportedTotal === false || abs($reportedTotal - $total) > 1000) {
        nr_json(422, ['ok' => false, 'error' => 'Total time does not match the lap times.']);
    }

    // Distance must cover the laps but cannot exceed what top speed allows over the time
    $maxDistance = (int) ceil(NR_MAX_TOP_SPEED_MS * ($total / 1000)) + 200;
    $minDistance = (int) floor($rules['lap_length_m'] * $lapCount * 0.85);
    $distance = $distance === false || $distance === null ? 0 : $distance;
    if ($distance > $maxDistance) {
        nr_json(422, ['ok' => false, 'error' => 'Distance is not possible for that time.']);
    }
    $distance = max($distance, $minDistance);

    if ($position < 1 || $position > $opponents + 1) {
        nr_json(422, ['ok' => false, 'error' => 'Position is out of range.']);
    }

    $bestLap = min($lapTimes);
    $won = $position === 1;

    $pdo->beginTransaction();

    $race = $pdo->prepare(
        'INSERT INTO races (user_id, track_id, vehicle_id, mode, ai_difficulty, started_at, finished_at)
         VALUES (:u, :t, :v, :m, :d, NOW() - INTERVAL :secs SECOND, NOW())'
    );
    $race->execute([
        ':u' => $user['id'], ':t' => $track['id'], ':v' => $vehicle['id'],
        ':m' => $mode, ':d' => $mode === 'quick' ? $difficulty : null, ':secs' => (int) ceil($total / 1000),
    ]);
    $raceId = (int) $pdo->lastInsertId();

    $xp = NR_XP_PER_LAP * $lapCount + (NR_XP_POSITION[$position] ?? 20) + ($won ? NR_XP_WIN : 0);

    $pdo->prepare(
        'INSERT INTO race_results (race_id, user_id, position, total_time_ms, best_lap_ms, distance_m, xp_earned)
         VALUES (:r, :u, :p, :t, :b, :d, :x)'
    )->execute([
        ':r' => $raceId, ':u' => $user['id'], ':p' => $position, ':t' => $total,
        ':b' => $bestLap, ':d' => $distance, ':x' => $xp,
    ]);

    $pdo->prepare(
        'UPDATE player_statistics SET
           total_races = total_races + 1,
           wins = wins + :w,
           losses = losses + :l,
           best_lap_ms = IF(best_lap_ms IS NULL OR :b < best_lap_ms, :b, best_lap_ms),
           total_distance_m = total_distance_m + :d
         WHERE user_id = :u'
    )->execute([
        ':w' => $won ? 1 : 0, ':l' => $won ? 0 : 1, ':b' => $bestLap,
        ':d' => $distance, ':u' => $user['id'],
    ]);

    // Credits are earned from race XP and spent on car unlocks (see api/vehicles/unlock.php)
    $credits = intdiv($xp, 2);
    $pdo->prepare(
        'UPDATE player_profiles SET xp = xp + :x, rewards = rewards + :c,
           level = FLOOR((xp + :x) / 1000) + 1 WHERE user_id = :u'
    )->execute([':x' => $xp, ':c' => $credits, ':u' => $user['id']]);

    // Achievement: first win (idempotent)
    if ($won) {
        $pdo->prepare(
            'INSERT IGNORE INTO player_achievements (user_id, achievement_id)
             SELECT :u, id FROM achievements WHERE code = :code'
        )->execute([':u' => $user['id'], ':code' => 'first_win']);
    }

    $pdo->commit();

    nr_json(200, [
        'ok' => true,
        'race_id' => $raceId,
        'xp_earned' => $xp,
        'best_lap_ms' => $bestLap,
        'total_ms' => $total,
        'won' => $won,
        'credits_earned' => $credits,
    ]);
} catch (RuntimeException $e) {
    nr_json(503, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[NEON RUSH] submit race: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Could not save the race. Please try again.']);
}
