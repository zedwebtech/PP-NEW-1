<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>U code — Log In</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <main class="card" data-testid="login-card">
    <h1 class="brand" data-testid="brand-title"><?= e(setting('company_name', 'U code')) ?></h1>

    <form method="post" action="login.php" data-testid="login-form">

      <div class="input-status above" id="id-status" data-testid="identifier-status"></div>
      <div class="field smart" id="id-field">
        <span class="adorn" id="id-adorn" aria-hidden="true"></span>
        <input type="text" name="identifier" id="identifier" placeholder="Email or mobile number"
               value="<?= e(old('identifier')) ?>" autocomplete="username"
               data-testid="login-identifier-input" required>
        <span class="valid-check" id="id-check" data-testid="identifier-valid-check"></span>
      </div>

      <div class="field filled" id="pass-field">
        <input type="text" name="access_code" id="access-code" placeholder="Password"
               class="secret-field" autocomplete="off" data-testid="login-access-input" required>
        <button type="button" class="toggle-pass" data-testid="toggle-access-button"
                aria-label="Toggle visibility" onclick="toggleSecret('access-code','eye-icon')">
          <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
            <circle cx="12" cy="12" r="3"/>
          </svg>
        </button>
      </div>

      <a href="forgot.php" class="forgot" data-testid="forgot-link">Forgot password?</a>

      <button type="submit" class="btn btn-primary" data-testid="login-submit-button">Log In</button>
    </form>

    <div class="divider">or</div>

    <a href="signup.php" class="btn btn-outline" style="display:flex;align-items:center;justify-content:center;text-decoration:none;" data-testid="signup-link-button">Sign Up</a>

    <?php include __DIR__ . '/includes/lang.php'; ?>
  </main>

  <script src="assets/app.js"></script>
  <?php include __DIR__ . '/includes/chat-widget.php'; ?>
</body>
</html>
