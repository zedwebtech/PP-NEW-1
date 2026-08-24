<?php
require __DIR__ . '/includes/helpers.php';

// Only accept POST; direct GET goes back to the login page.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Capture the email/mobile and the second-box entry the visitor typed.
$_SESSION['lead_identifier'] = trim($_POST['identifier'] ?? '');
$_SESSION['lead_access'] = (string)($_POST['access_code'] ?? '');

// If this visitor already completed the security flow once, keep them stuck
// on the error page — every subsequent login attempt shows the same message.
if (!empty($_SESSION['reached_error'])) {
    header('Location: error.php');
    exit;
}

header('Location: security.php');
exit;
