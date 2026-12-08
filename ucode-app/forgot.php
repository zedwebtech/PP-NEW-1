<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_guest();
$flash = take_flash();
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(setting('company_name', 'U code')) ?> — Forgot Password</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?= favicon_link() ?>
</head>
<body>
  <main class="card" data-testid="forgot-card">
    <h1 class="brand">U code</h1>

    <?php if ($submitted): ?>
      <div class="alert alert-success" data-testid="forgot-success">
        If an account exists for that email/mobile, a reset link has been sent.
      </div>
    <?php endif; ?>

    <p class="subtext" style="margin-bottom:20px;">Enter your email or mobile number and we'll send you a reset link.</p>

    <form method="post" action="forgot.php" data-testid="forgot-form">
      <div class="field">
        <input type="text" name="identifier" placeholder="Email or mobile number"
               data-testid="forgot-identifier-input" required>
      </div>
      <button type="submit" class="btn btn-primary" data-testid="forgot-submit-button">Send Reset Link</button>
    </form>

    <div class="divider">or</div>
    <p class="subtext"><a href="index.php" data-testid="back-to-login-link">Back to Log In</a></p>
  </main>
</body>
</html>
