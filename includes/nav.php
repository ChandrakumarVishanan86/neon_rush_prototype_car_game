<?php
/** NEON RUSH - main menu bar for signed-in pages. */
declare(strict_types=1);
$navItems = [
    'dashboard.php'   => 'Menu',
    'game.php'        => 'Play',
    'garage.php'      => 'Garage',
    'tracks.php'      => 'Tracks',
    'leaderboard.php' => 'Leaderboard',
    'achievements.php' => 'Achievements',
    'profile.php'     => 'Profile',
    'settings.php'    => 'Settings',
];
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<nav class="menu-nav glass" aria-label="Main menu">
  <span class="logo">NEON RUSH</span>
  <ul>
    <?php foreach ($navItems as $href => $label): ?>
      <li><a href="<?= nr_e($href) ?>" class="<?= $current === $href ? 'is-current' : '' ?>"><?= nr_e($label) ?></a></li>
    <?php endforeach; ?>
    <li><button type="button" class="link-btn" data-logout>Sign out</button></li>
  </ul>
</nav>
