<?php
/** NEON RUSH - logout page: ends the session and returns to login. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

nr_logout_user();
header('Location: login.php');
exit;
