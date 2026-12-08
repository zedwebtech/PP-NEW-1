<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_guest();
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(setting('company_name', 'U code')) ?> — Sign Up</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?= favicon_link() ?>
</head>
<body>
  <main class="card" data-testid="signup-card">
    <h1 class="brand">U code</h1>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" data-testid="flash-message">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="register.php" data-testid="signup-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="field">
        <input type="text" name="identifier" placeholder="Email or mobile number"
               value="<?= e(old('identifier')) ?>" autocomplete="username"
               data-testid="signup-identifier-input" required>
      </div>

      <div class="field filled">
        <input type="password" name="password" id="password" placeholder="Password (min 6 characters)"
               autocomplete="new-password" data-testid="signup-password-input" required>
        <button type="button" class="toggle-pass" aria-label="Show password"
                data-testid="toggle-password-button" onclick="togglePassword()">
          <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
            <circle cx="12" cy="12" r="3"/>
          </svg>
        </button>
      </div>

      <div class="field">
        <input type="password" name="confirm" placeholder="Confirm password"
               autocomplete="new-password" data-testid="signup-confirm-input" required>
      </div>

      <button type="submit" class="btn btn-primary" style="margin-top:6px;" data-testid="signup-submit-button">Create Account</button>
    </form>

    <div class="divider">or</div>

    <p class="subtext">Already have an account? <a href="index.php" data-testid="back-to-login-link">Log In</a></p>

    <?php include __DIR__ . '/includes/lang.php'; ?>
  </main>

  <script src="assets/app.js"></script>
</body>
</html>
