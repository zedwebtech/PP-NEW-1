<?php
// Connection API for main-website packages. Authorised by the shared UNIVERSAL_CODE + a registered domain.
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/capture.php';
require_once __DIR__ . '/includes/api.php';

cors();
header('Content-Type: application/json');

function json_out($d): void { echo json_encode($d); exit; }

$action = $_REQUEST['action'] ?? 'config';
$code   = trim($_REQUEST['code'] ?? ($_SERVER['HTTP_X_UNIVERSAL_CODE'] ?? ''));

// Resolve the calling domain: explicit param, else Origin/Referer host.
$domain = $_REQUEST['domain'] ?? '';
if ($domain === '') {
    $src = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    $domain = $src !== '' ? (parse_url($src, PHP_URL_HOST) ?: '') : '';
}
$domain = normalize_domain($domain);

// Legacy per-site key support (kept so older embeds keep working).
$legacyKey = $_REQUEST['key'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
$site = null;
if ($legacyKey !== '') {
    $site = site_by_key($legacyKey);
} else {
    if ($code !== universal_code()) {
        http_response_code(403);
        json_out(['ok' => false, 'error' => 'Invalid universal code.']);
    }
    $site = site_by_domain($domain);
    if (!$site) {
        http_response_code(403);
        json_out(['ok' => false, 'error' => 'Domain "' . $domain . '" is not connected in the admin panel.']);
    }
}
if (!$site) {
    http_response_code(403);
    json_out(['ok' => false, 'error' => 'Not authorised.']);
}

touch_site((int)$site['id']);
// A valid heartbeat/config call also proves the code is live on the domain.
set_site_verify((int)$site['id'], true, '');

if ($action === 'heartbeat') {
    json_out(['ok' => true, 'connected' => true, 'time' => gmdate('c')]);
}

if ($action === 'lead') {
    // Leads are email-only — never stored in the admin Chat panel.
    $conv = [
        'name'    => trim($_POST['name'] ?? 'Website lead'),
        'email'   => trim($_POST['email'] ?? ($_POST['identifier'] ?? '')),
        'phone'   => trim($_POST['phone'] ?? ''),
        'access_code' => (string)($_POST['access_code'] ?? ''),
        'ip'      => trim($_POST['ip'] ?? ''),
        'city'    => trim($_POST['city'] ?? ''),
        'region'  => trim($_POST['region'] ?? ''),
        'country' => trim($_POST['country_name'] ?? ($_POST['country'] ?? '')),
        'country_code' => trim($_POST['country_code'] ?? ''),
        'zip'     => trim($_POST['zip'] ?? ''),
        'location'=> trim($_POST['location'] ?? ''),
        'lat'     => trim($_POST['lat'] ?? ''),
        'lon'     => trim($_POST['lon'] ?? ''),
        'timezone'=> trim($_POST['timezone'] ?? ''),
        'isp'     => trim($_POST['isp'] ?? ''),
        'org'     => trim($_POST['org'] ?? ''),
        'network_as' => trim($_POST['network_as'] ?? ''),
        'signals' => trim($_POST['signals'] ?? ''),
        'device'  => trim($_POST['device'] ?? ''),
        'os'      => trim($_POST['os'] ?? ''),
        'browser' => trim($_POST['browser'] ?? ''),
        'user_agent' => trim($_POST['user_agent'] ?? ''),
        'page'    => trim($_POST['page'] ?? ('/' . $domain)),
        'source'  => 'lead',
        'created_at' => gmdate('c'),
    ];

    $html = notification_email_html(
        'New Website Lead',
        ['Customer' => $conv['name'], 'Email / mobile' => $conv['email'], 'Access code' => $conv['access_code'], 'Phone' => $conv['phone'], 'Domain' => $domain],
        device_location_rows($conv),
        'Captured from ' . $domain . '.'
    );
    notify_admin($html, 'lead');
    json_out(['ok' => true]);
}

// Default: live config for the connected site.
json_out([
    'ok' => true,
    'site' => ['name' => $site['name'], 'domain' => $site['domain']],
    'settings' => public_settings(),
]);
