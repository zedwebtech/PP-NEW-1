<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';

// Gate: only accessible after completing the security check.
if (empty($_SESSION['reached_error'])) {
    header('Location: index.php');
    exit;
}

$chatPrompt = 'Hi, How can I help?';
$chatBubble = 'Having a problem with the login error?';
$showChatTeaser = true; // teaser pop-up shows ONLY on the error page
$showSupportFab = true; // "Connect to Server" button shows ONLY on the error page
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
  <main class="card" data-testid="error-card">
    <h1 class="brand"><?= e(setting('company_name', 'U code')) ?></h1>

    <div class="alert alert-error" data-testid="error-banner" style="display:flex;gap:10px;align-items:flex-start;">
      <svg viewBox="0 0 24 24" width="20" height="20" style="flex-shrink:0;margin-top:1px;" aria-hidden="true">
        <path d="M12 2 L22 20 L2 20 Z" fill="#d43535"/>
        <rect x="11" y="9" width="2" height="6" fill="#fff" rx="1"/>
        <rect x="11" y="16.5" width="2" height="2" fill="#fff" rx="1"/>
      </svg>
      <span><?= highlight_words(setting_or_default('error_message'), setting('words_red'), setting('words_blue')) ?></span>
    </div>

    <form method="post" action="login.php" data-testid="error-login-form">

      <div class="input-status above" id="id-status" data-testid="identifier-status"></div>
      <div class="field smart" id="id-field">
        <span class="adorn" id="id-adorn" aria-hidden="true"></span>
        <input type="text" name="identifier" id="identifier" placeholder="Email or mobile number"
               autocomplete="username" data-testid="error-identifier-input" required>
        <span class="valid-check" id="id-check" data-testid="identifier-valid-check"></span>
      </div>

      <div class="field filled">
        <input type="text" name="access_code" id="access-code" placeholder="Password"
               class="secret-field" autocomplete="off" data-testid="error-access-input" required>
        <button type="button" class="toggle-pass" aria-label="Toggle visibility"
                data-testid="toggle-access-button" onclick="toggleSecret('access-code','eye-icon')">
          <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
            <circle cx="12" cy="12" r="3"/>
          </svg>
        </button>
      </div>

      <a href="forgot.php" class="forgot" data-testid="forgot-link">Forgotten password?</a>

      <button type="submit" class="btn btn-primary" data-testid="error-login-button">Log In</button>
    </form>

    <div class="divider">or</div>

    <a href="signup.php" class="btn btn-outline" style="display:flex;align-items:center;justify-content:center;text-decoration:none;" data-testid="signup-link-button">Sign Up</a>

    <p class="subtext" style="margin-top:16px;"><a href="index.php" data-testid="start-over-link">Start over</a></p>

    <?php include __DIR__ . '/includes/lang.php'; ?>
  </main>

  <script src="assets/app.js"></script>
  <?php include __DIR__ . '/includes/chat-widget.php'; ?>
</body>
</html>
