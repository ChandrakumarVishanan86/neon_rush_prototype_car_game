<?php
/**
 * NEON RUSH - Security helpers: CSRF, output escaping, JSON responses, rate limiting.
 */
declare(strict_types=1);

function nr_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nr_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function nr_verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function nr_json(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Read JSON body or form POST, return associative array. */
function nr_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

/**
 * Simple DB-backed rate limiter for sensitive endpoints.
 * Uses the login_attempts table (created in database/neon_rush.sql).
 */
function nr_rate_limited(PDO $pdo, string $bucket, int $maxAttempts, int $windowSeconds): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE bucket = :bucket AND ip = :ip AND attempted_at > (NOW() - INTERVAL :win SECOND)'
    );
    $stmt->execute([':bucket' => $bucket, ':ip' => $ip, ':win' => $windowSeconds]);
    return (int) $stmt->fetchColumn() >= $maxAttempts;
}

function nr_record_attempt(PDO $pdo, string $bucket): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $pdo->prepare('INSERT INTO login_attempts (bucket, ip) VALUES (:bucket, :ip)');
    $stmt->execute([':bucket' => $bucket, ':ip' => $ip]);
}
