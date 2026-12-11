<?php
/** NEON RUSH - entry point. Sends visitors to the right page. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

header('Location: ' . (nr_current_user() ? 'dashboard.php' : 'login.php'));
exit;
