<?php
/**
 * NEON RUSH - Application configuration (server-side only).
 * Base URL is detected at runtime, so the project works in any WAMP folder.
 */

declare(strict_types=1);

return [
    'app_name'        => 'NEON RUSH',
    'app_version'     => '0.1.0',
    'debug'           => (bool) (getenv('NR_DEBUG') ?: false),
    'session_name'    => 'neon_rush_sid',
    'session_lifetime' => 60 * 60 * 24 * 7,   // 7 days when "remember me" is ticked
    'login_rate_limit' => ['max_attempts' => 5, 'window_seconds' => 900],
    'timezone'        => 'Asia/Colombo',
];
