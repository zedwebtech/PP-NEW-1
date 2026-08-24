<?php
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/config/db.php';

require_guest();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signup.php');
    exit;
}

if (!verify_csrf($_POST['csrf'] ?? null)) {
    set_flash('error', 'Your session expired. Please try again.');
    header('Location: signup.php');
    exit;
}

$identifier = trim($_POST['identifier'] ?? '');
$password   = (string)($_POST['password'] ?? '');
$confirm    = (string)($_POST['confirm'] ?? '');

set_old(['identifier' => $identifier]);

$isEmail  = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
$isMobile = preg_match('/^\+?[0-9]{7,15}$/', $identifier) === 1;

if ($identifier === '') {
    set_flash('error', 'Please enter an email or mobile number.');
    header('Location: signup.php');
    exit;
}
if (!$isEmail && !$isMobile) {
    set_flash('error', 'Enter a valid email address or mobile number.');
    header('Location: signup.php');
    exit;
}
if (strlen($password) < 6) {
    set_flash('error', 'Password must be at least 6 characters.');
    header('Location: signup.php');
    exit;
}
if ($password !== $confirm) {
    set_flash('error', 'Passwords do not match.');
    header('Location: signup.php');
    exit;
}

$db = get_db();
$exists = $db->prepare('SELECT id FROM users WHERE identifier = :id');
$exists->execute([':id' => $identifier]);
if ($exists->fetch()) {
    set_flash('error', 'An account with this email/mobile already exists.');
    header('Location: signup.php');
    exit;
}

$insert = $db->prepare('INSERT INTO users (identifier, password_hash, created_at) VALUES (:id, :hash, :ts)');
$insert->execute([
    ':id'   => $identifier,
    ':hash' => password_hash($password, PASSWORD_DEFAULT),
    ':ts'   => gmdate('c'),
]);

session_regenerate_id(true);
$_SESSION['user_id']    = (int)$db->lastInsertId();
$_SESSION['identifier'] = $identifier;
clear_old();

header('Location: dashboard.php');
exit;
