<?php
/**
 * NEON RUSH - Sign in / Register page.
 * Stage 3: glass UI on an animated grid. Stage 4 swaps the backdrop for the 3D scene.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (nr_current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Sign In';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>
<div class="bg-grid" aria-hidden="true"></div>
<canvas id="bg-canvas" aria-hidden="true"></canvas>

<main class="auth-shell">
  <section class="glass auth-card">
    <div class="brand">
      <h1>NEON RUSH</h1>
      <p>Enter the street circuit</p>
    </div>

    <div class="tabs" role="tablist">
      <button type="button" class="active" data-target="login-form" role="tab">Sign in</button>
      <button type="button" data-target="register-form" role="tab">Register</button>
    </div>

    <form id="login-form" class="auth-form" novalidate>
      <div class="field">
        <input id="identity" name="identity" type="text" autocomplete="username" placeholder=" " required>
        <label for="identity">Username or email</label>
        <div class="error"></div>
      </div>

      <div class="field">
        <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder=" " required>
        <label for="login-password">Password</label>
        <button type="button" class="toggle-pass">SHOW</button>
        <div class="error"></div>
      </div>

      <div class="row">
        <label><input type="checkbox" name="remember"> Remember me</label>
        <button type="button" class="link-btn" data-forgot>Forgot password?</button>
      </div>

      <button type="submit" class="btn btn--block">Start engine</button>
    </form>

    <form id="register-form" class="auth-form" novalidate hidden>
      <div class="field">
        <input id="full_name" name="full_name" type="text" autocomplete="name" placeholder=" " required>
        <label for="full_name">Full name</label>
        <div class="error"></div>
      </div>
      <div class="field">
        <input id="username" name="username" type="text" autocomplete="username" placeholder=" " required>
        <label for="username">Username</label>
        <div class="error"></div>
      </div>
      <div class="field">
        <input id="email" name="email" type="email" autocomplete="email" placeholder=" " required>
        <label for="email">Email</label>
        <div class="error"></div>
      </div>
      <div class="field">
        <input id="reg-password" name="password" type="password" autocomplete="new-password" placeholder=" " required>
        <label for="reg-password">Password (8+ characters)</label>
        <button type="button" class="toggle-pass">SHOW</button>
        <div class="error"></div>
      </div>
      <div class="field">
        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" placeholder=" " required>
        <label for="confirm_password">Confirm password</label>
        <div class="error"></div>
      </div>
      <button type="submit" class="btn btn--block">Create account</button>
    </form>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/auth.js"></script>
<script type="module">
  import { mountBackdrop } from './game/scenes/backdrop.js';
  mountBackdrop(document.getElementById('bg-canvas'));
</script>
