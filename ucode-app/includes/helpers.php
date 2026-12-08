<?php
// Shared helpers: session, flash messages, auth guards.

if (session_status() === PHP_SESSION_NONE) {
    // Persist sessions inside the app volume so they survive PHP restarts/reinstalls,
    // and keep them alive for 30 days so the admin/agent stay logged in until they log out.
    $lifetime = 60 * 60 * 24 * 30;
    $sessDir = __DIR__ . '/../data/sessions';
    if (!is_dir($sessDir)) { @mkdir($sessDir, 0770, true); }
    if (is_dir($sessDir) && is_writable($sessDir)) { session_save_path($sessDir); }
    ini_set('session.gc_maxlifetime', (string) $lifetime);
    ini_set('session.cookie_lifetime', (string) $lifetime);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Preserve the previously typed identifier after a failed submit.
function old(string $key): string
{
    if (!empty($_SESSION['old'][$key])) {
        return $_SESSION['old'][$key];
    }
    return '';
}

function set_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) || !empty($_SESSION['logged_in']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

function require_guest(): void
{
    if (is_logged_in()) {
        header('Location: dashboard.php');
        exit;
    }
}

// CSRF protection for all POST forms.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
