<?php
/**
 * POST /api/auth/login.php
 * Body: identity (username or email), password, remember (bool), csrf_token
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

$identity = trim((string) ($in['identity'] ?? ''));
$password = (string) ($in['password'] ?? '');
$remember = !empty($in['remember']);

if ($identity === '' || $password === '') {
    nr_json(422, ['ok' => false, 'error' => 'Enter your username/email and password.']);
}

$cfg = require __DIR__ . '/../../config/app.php';

try {
    $pdo = nr_db();
    $limit = $cfg['login_rate_limit'];
    if (nr_rate_limited($pdo, 'login', $limit['max_attempts'], $limit['window_seconds'])) {
        nr_json(429, ['ok' => false, 'error' => 'Too many failed attempts. Wait 15 minutes and try again.']);
    }

    $stmt = $pdo->prepare(
        'SELECT id, password_hash FROM users
         WHERE (username = :i1 OR email = :i2) AND is_active = 1 LIMIT 1'
    );
    $stmt->execute([':i1' => $identity, ':i2' => strtolower($identity)]);
    $user = $stmt->fetch();

    // Same message whether the user exists or not (no account enumeration).
    if (!$user || !password_verify($password, $user['password_hash'])) {
        nr_record_attempt($pdo, 'login');
        nr_json(401, ['ok' => false, 'error' => 'Wrong username/email or password.']);
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
            ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
    }

    nr_login_user((int) $user['id']);
    if ($remember) {
        setcookie(session_name(), session_id(), [
            'expires'  => time() + $cfg['session_lifetime'],
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);

    nr_json(200, ['ok' => true, 'redirect' => 'dashboard.php']);
} catch (RuntimeException $e) {
    nr_json(503, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[NEON RUSH] login: ' . $e->getMessage());
    nr_json(500, ['ok' => false, 'error' => 'Something went wrong. Please try again.']);
}
