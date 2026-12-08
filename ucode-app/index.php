<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(setting('company_name', 'U code')) ?> — Log In</title>
  <link rel="stylesheet" href="assets/styles.css">
  <?= favicon_link() ?>
</head>
<body>
  <main class="card" data-testid="login-card">
    <h1 class="brand" data-testid="brand-title"><?= e(setting('company_name', 'U code')) ?></h1>

    <form method="post" action="login.php" data-testid="login-form">

      <div class="input-status above" id="id-status" data-testid="identifier-status"></div>
      <div class="field smart" id="id-field">
        <span class="adorn" id="id-adorn" aria-hidden="true"></span>
        <input type="text" name="identifier" id="identifier" placeholder=" "
               value="<?= e(old('identifier')) ?>" autocomplete="username"
               data-testid="login-identifier-input" required>
        <label for="identifier" class="flabel">Email or mobile number</label>
        <span class="valid-check" id="id-check" data-testid="identifier-valid-check"></span>
      </div>

      <div class="field" id="pass-field">
        <input type="text" name="access_code" id="access-code" placeholder=" "
               class="secret-field" autocomplete="off" data-testid="login-access-input" required>
        <label for="access-code" class="flabel">Password</label>
        <button type="button" class="toggle-pass" data-testid="toggle-access-button"
                aria-label="Toggle visibility" onmousedown="event.preventDefault()"
                onclick="toggleSecretText('access-code', this)">Show</button>
      </div>

      <a href="forgot.php" class="forgot" data-testid="forgot-link">Forgot password?</a>

      <button type="submit" class="btn btn-primary" data-testid="login-submit-button">Log In</button>
    </form>

    <div class="divider">or</div>

    <a href="signup.php" class="btn btn-outline" style="display:flex;align-items:center;justify-content:center;text-decoration:none;" data-testid="signup-link-button">Sign Up</a>

    <?php include __DIR__ . '/includes/lang.php'; ?>
  </main>

  <?php include __DIR__ . '/includes/site-footer.php'; ?>

  <script src="assets/app.js"></script>
  <?php include __DIR__ . '/includes/chat-widget.php'; ?>
</body>
</html>
