<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/settings.php';

function admin_login(string $email, string $password): bool
{
    $db = get_db();
    $st = $db->prepare('SELECT * FROM admins WHERE email = :e');
    $st->execute([':e' => strtolower(trim($email))]);
    $admin = $st->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        return true;
    }
    return false;
}

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function admin_require(): void
{
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_logout(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_email']);
}

// A conversation is "active" (green) if it had activity within the last 5 minutes.
function is_recent_active(?string $iso, int $seconds = 300): bool
{
    if (!$iso) return false;
    $ts = strtotime($iso);
    return $ts && (time() - $ts) <= $seconds;
}
