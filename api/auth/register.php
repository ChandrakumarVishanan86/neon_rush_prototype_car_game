<?php
/**
 * POST /api/auth/register.php
 * Body: full_name, username, email, password, confirm_password, csrf_token
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

nr_session_start();
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    nr_json(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

$in = nr_input();
if (!nr_verify_csrf($in['csrf_token'] ?? null)) {
    nr_json(419, ['ok' => false, 'error' => 'Session expired. Please refresh and try again.']);
}

$fullName = trim((string) ($in['full_name'] ?? ''));
$username = trim((string) ($in['username'] ?? ''));
$email    = strtolower(trim((string) ($in['email'] ?? '')));
$password = (string) ($in['password'] ?? '');
$confirm  = (string) ($in['confirm_password'] ?? '');

$errors = [];
if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
    $errors['full_name'] = 'Full name must be 2-120 characters.';
}
if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $username)) {
    $errors['username'] = 'Username: 3-32 letters, numbers or underscore.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    $errors['email'] = 'Enter a valid email address.';
}
if (strlen($password) < 8 || strlen($password) > 72) {
    $errors['password'] = 'Password must be 8-72 characters.';
}
if (!hash_equals($password, $confirm)) {
    $errors['confirm_password'] = 'Passwords do not match.';
}
if ($errors) {
    nr_json(422, ['ok' => false, 'error' => 'Please fix the highlighted fields.', 'fields' => $errors]);
}

try {
    $pdo = nr_db();
    if (nr_rate_limited($pdo, 'register', 10, 3600)) {
        nr_json(429, ['ok' => false, 'error' => 'Too many attempts. Try again later.']);
    }

    $check = $pdo->prepare('SELECT username, email FROM users WHERE username = :u OR email = :e LIMIT 1');
    $check->execute([':u' => $username, ':e' => $email]);
    if ($row = $check->fetch()) {
        $field = strcasecmp($row['username'], $username) === 0 ? 'username' : 'email';
        nr_json(409, ['ok' => false, 'error' => 'That ' . $field . ' is already registered.', 'fields' => [$field => 'Already taken.']]);
    }

    $pdo->beginTransaction();
    $ins = $pdo->prepare(
        'INSERT INTO users (username, email, full_name, password_hash) VALUES (:u, :e, :f, :h)'
    );
    $ins->execute([
        ':u' => $username,
        ':e' => $email,
        ':f' => $fullName,
        ':h' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $userId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO player_profiles (user_id) VALUES (:id)')->execute([':id' => $userId]);
    $pdo->prepare('INSERT INTO player_statistics (user_id) VALUES (:id)')->execute([':id' => $userId]);
    $pdo->prepare('INSERT INTO player_settings (user_id) VALUES (:id)')->execute([':id' => $userId]);
    $pdo->prepare(
        'INSERT INTO player_vehicles (user_id, vehicle_id)
         SELECT :id, id FROM vehicles WHERE is_default = 1'
    )->execute([':id' => $userId]);
    $pdo->commit();

    nr_record_attempt($pdo, 'register');
    nr_json(201, ['ok' => true, 'message' => 'Account created. Please sign in.']);
} catch (RuntimeException $e) {
    nr_json(503, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[NEON RUSH] register: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Something went wrong. Please try again.']);
}
