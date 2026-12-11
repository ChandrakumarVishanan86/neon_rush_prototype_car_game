<?php
/**
 * NEON RUSH - Session + authentication helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';

function nr_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('neon_rush_sid');
    // Keep server-side session data for as long as the "remember me" cookie (7 days)
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 7));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function nr_current_user(): ?array
{
    nr_session_start();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = nr_db()->prepare(
        'SELECT id, username, email, full_name FROM users WHERE id = :id AND is_active = 1'
    );
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

/** Page guard: redirect to login if not signed in. */
function nr_require_login(): array
{
    $user = nr_current_user();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

/** API guard: 401 JSON if not signed in. */
function nr_require_api_login(): array
{
    $user = nr_current_user();
    if ($user === null) {
        nr_json(401, ['ok' => false, 'error' => 'Please sign in first.']);
    }
    return $user;
}

/** Called after a successful login. Regenerates session ID to prevent fixation. */
function nr_login_user(int $userId): void
{
    nr_session_start();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function nr_logout_user(): void
{
    nr_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
