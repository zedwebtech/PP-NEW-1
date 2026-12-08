<?php
require_once __DIR__ . '/settings.php';

// Public settings safe to expose to connected websites (never secrets).
function public_settings(): array
{
    $keys = ['company_name', 'website_domain', 'error_message', 'welcome_message',
        'chat_message', 'call_message', 'support_phone', 'whatsapp_number', 'whatsapp_message',
        'chat_teaser', 'quick_replies'];
    $out = [];
    foreach ($keys as $k) $out[$k] = setting($k);
    $out['chat_prompt'] = 'Hi, How can I help?';
    return $out;
}

function cors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    header('Access-Control-Allow-Origin: ' . ($origin !== '' ? $origin : '*'));
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Api-Key');
    header('Access-Control-Max-Age: 86400');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
}

function site_by_key(?string $key): ?array
{
    if (!$key) return null;
    $st = get_db()->prepare('SELECT * FROM sites WHERE api_key = :k AND active = 1');
    $st->execute([':k' => $key]);
    $r = $st->fetch();
    return $r ?: null;
}

function touch_site(int $id): void
{
    get_db()->prepare('UPDATE sites SET last_seen = :t WHERE id = :i')->execute([':t' => gmdate('c'), ':i' => $id]);
}

function generate_api_key(): string
{
    return 'uc_' . bin2hex(random_bytes(24));
}

function create_site(string $name, string $domain): array
{
    $db = get_db();
    // Prevent duplicate rows / stale keys for the same domain.
    $ex = $db->prepare('SELECT * FROM sites WHERE domain = :d');
    $ex->execute([':d' => $domain]);
    if ($row = $ex->fetch()) return $row;

    $key = generate_api_key();
    $db->prepare('INSERT INTO sites (name, domain, api_key, active, created_at) VALUES (:n,:d,:k,1,:t)')
       ->execute([':n' => $name, ':d' => $domain, ':k' => $key, ':t' => gmdate('c')]);
    return ['id' => (int)$db->lastInsertId(), 'name' => $name, 'domain' => $domain, 'api_key' => $key];
}

function normalize_domain(string $d): string
{
    $d = strtolower(trim($d));
    $d = preg_replace('#^https?://#i', '', $d);
    $d = preg_replace('#/.*$#', '', $d);   // strip any path
    $d = preg_replace('#^www\.#', '', $d); // treat www + apex as the same site
    return rtrim($d, '/');
}

function site_by_domain(?string $domain): ?array
{
    if (!$domain) return null;
    $st = get_db()->prepare('SELECT * FROM sites WHERE domain = :d AND active = 1');
    $st->execute([':d' => normalize_domain($domain)]);
    $r = $st->fetch();
    return $r ?: null;
}

// Simple HTTP GET/POST using streams (no cURL dependency).
function uc_http_get(string $url, int $timeout = 5): ?string
{
    $ctx = stream_context_create([
        'http' => ['method' => 'GET', 'timeout' => $timeout, 'follow_location' => 1, 'max_redirects' => 4,
            'header' => "User-Agent: UCodeConnect/1.0\r\nAccept: text/html\r\n", 'ignore_errors' => true],
        'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $data = @file_get_contents($url, false, $ctx);
    return $data === false ? null : $data;
}

function uc_http_post(string $url, array $data, int $timeout = 6): ?string
{
    $body = http_build_query($data);
    $ctx = stream_context_create([
        'http' => ['method' => 'POST', 'timeout' => $timeout,
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: UCodeConnect/1.0\r\n",
            'content' => $body, 'ignore_errors' => true],
        'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $r = @file_get_contents($url, false, $ctx);
    return $r === false ? null : $r;
}

// Fetch the domain and confirm the universal code marker is present in its HTML.
function verify_remote_site(string $domain): array
{
    $code = universal_code();
    $domain = normalize_domain($domain);
    if ($domain === '') return ['ok' => false, 'error' => 'No domain provided.'];
    foreach (['https://', 'http://'] as $sch) {
        $html = uc_http_get($sch . $domain . '/');
        if ($html !== null) {
            if (strpos($html, $code) !== false) return ['ok' => true, 'error' => ''];
            return ['ok' => false, 'error' => 'Reachable, but the universal code was not found on ' . $domain . '. Upload the main-website package to this domain.'];
        }
    }
    return ['ok' => false, 'error' => 'Could not reach ' . $domain . '. Check the domain and that the website is live.'];
}

function set_site_verify(int $id, bool $ok, string $err): void
{
    get_db()->prepare('UPDATE sites SET verified = :v, verify_error = :e, verify_checked = :c WHERE id = :i')
        ->execute([':v' => $ok ? gmdate('c') : '', ':e' => $err, ':c' => gmdate('c'), ':i' => $id]);
}
