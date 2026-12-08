<?php
// Tiny .env loader (no external deps).
function load_env(string $path): void
{
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line === '' || $line[0] === '#') continue;
        $pos = strpos($line, '=');
        if ($pos === false) continue;
        $k = trim(substr($line, 0, $pos));
        $v = trim(substr($line, $pos + 1));
        $v = trim($v, "\"'");
        if (getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

load_env(__DIR__ . '/../.env');

function envv(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return $v === false ? $default : $v;
}

// Shared "universal code" — identical in the admin package and every main-website package.
function universal_code(): string
{
    $c = trim((string)envv('UNIVERSAL_CODE', 'UCODE-LINK-2026'));
    return $c !== '' ? $c : 'UCODE-LINK-2026';
}

// When set (main-website package), leads/chats are sent to this admin panel. Empty = local admin.
function admin_url(): string
{
    return rtrim((string)envv('ADMIN_URL', ''), '/');
}
