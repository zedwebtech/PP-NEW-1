<?php
// Shared visitor-capture + notification helpers (leads & chats).
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/geo.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/api.php';

// Friendly fallback used when the AI service is unavailable.
function ai_ack_fallback(string $name): string
{
    $who = $name !== '' ? ', ' . $name : '';
    return 'Thanks so much for reaching out' . $who . '! One of our support agents will be with you in just a few moments. '
        . 'In the meantime, feel free to add any extra details below and we\'ll get right on it.';
}

// Generate a short acknowledgment for the "continue" step.
// NOTE: the LLM subprocess is intentionally disabled here — it could hang and block
// the single-worker PHP server. We return the admin-configured message instantly.
function ai_ack(string $name, string $issue, string $company, string $fallback = ''): string
{
    return trim($fallback) !== '' ? trim($fallback) : ai_ack_fallback($name);
}

function capture_visitor(string $page): array
{
    $ip = client_ip();
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $uaInfo = parse_user_agent($ua);
    $geo = geo_lookup($ip);
    return array_merge($geo, [
        'ip' => $ip, 'user_agent' => $ua, 'page' => $page,
        'device' => $uaInfo['device'], 'os' => $uaInfo['os'], 'browser' => $uaInfo['browser'],
    ]);
}

function insert_conversation(PDO $db, array $d): int
{
    $cols = ['name', 'email', 'phone', 'access_code', 'ip', 'city', 'region', 'country', 'country_code', 'zip',
        'location', 'lat', 'lon', 'timezone', 'isp', 'org', 'network_as', 'signals',
        'device', 'os', 'browser', 'user_agent', 'page', 'status', 'source', 'created_at', 'updated_at'];
    $now = gmdate('c');
    $d['created_at'] = $d['created_at'] ?? $now;
    $d['updated_at'] = $d['updated_at'] ?? $now;
    $d['status'] = $d['status'] ?? 'open';

    $ph = implode(', ', array_map(fn($c) => ":$c", $cols));
    $sql = 'INSERT INTO conversations (' . implode(', ', $cols) . ") VALUES ($ph)";
    $params = [];
    foreach ($cols as $c) $params[":$c"] = (string)($d[$c] ?? '');
    $db->prepare($sql)->execute($params);
    return (int)$db->lastInsertId();
}

function cap_fmt_utc(?string $iso): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    return $ts ? gmdate('Y-m-d H:i:s', $ts) . ' UTC' : '—';
}

// The exact "Customer device & location" rows (used by email + admin detail).
function device_location_rows(array $c): array
{
    $lat = $c['lat'] ?? '';
    $lon = $c['lon'] ?? '';
    return [
        'Submitted at'     => cap_fmt_utc($c['created_at'] ?? null),
        'IP address'       => ($c['ip'] ?? '') ?: '—',
        'Device'           => ($c['device'] ?? '') ?: '—',
        'Operating system' => ($c['os'] ?? '') ?: '—',
        'Browser'          => ($c['browser'] ?? '') ?: '—',
        'Location'         => ($c['location'] ?? '') ?: '—',
        'Country'          => ($c['country'] ?? '') ?: '—',
        'State / Region'   => ($c['region'] ?? '') ?: '—',
        'Postal code'      => ($c['zip'] ?? '') ?: '—',
        'Coordinates'      => ($lat !== '' && $lon !== '') ? ($lat . ', ' . $lon) : '—',
        'Timezone'         => ($c['timezone'] ?? '') ?: '—',
        'ISP'              => ($c['isp'] ?? '') ?: '—',
        'Organisation'     => ($c['org'] ?? '') ?: '—',
        'Network (AS)'     => ($c['network_as'] ?? '') ?: '—',
        'Signals'          => ($c['signals'] ?? '') ?: '—',
    ];
}

function _em_row(string $k, string $v): string
{
    return '<tr><td style="padding:4px 0;color:#64748b;font-size:12px;vertical-align:top;">' . e($k)
        . '</td><td style="padding:4px 0 4px 10px;text-align:right;font-weight:bold;color:#0f172a;font-size:12px;word-break:break-word;">' . e($v) . '</td></tr>';
}

// Compact two-column HTML email: customer details on the left, device/location on the right.
function notification_email_html(string $title, array $customer, array $rows, ?string $note = null): string
{
    $colTable = function (array $data): string {
        $t = '';
        foreach ($data as $k => $v) { if ($v === '' || $v === null) continue; $t .= _em_row((string)$k, (string)$v); }
        return '<table role="presentation" width="100%" style="border-collapse:collapse;">' . $t . '</table>';
    };

    $noteHtml = $note ? '<div style="padding:10px 20px;background:#f8fafc;color:#64748b;font-size:12px;border-bottom:1px solid #eef1f5;">' . e($note) . '</div>' : '';

    return '<div style="max-width:640px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">'
        . '<div style="background:#0f172a;color:#ffffff;padding:14px 20px;font-size:16px;font-weight:bold;">' . e($title) . '</div>'
        . $noteHtml
        . '<table role="presentation" width="100%" style="border-collapse:collapse;"><tr>'
        . '<td valign="top" style="width:50%;padding:16px 20px;border-right:1px solid #eef1f5;">'
        .   '<div style="font-size:11px;font-weight:bold;letter-spacing:0.05em;color:#94a3b8;text-transform:uppercase;margin-bottom:8px;">Customer</div>'
        .   $colTable($customer)
        . '</td>'
        . '<td valign="top" style="width:50%;padding:16px 20px;">'
        .   '<div style="font-size:11px;font-weight:bold;letter-spacing:0.05em;color:#94a3b8;text-transform:uppercase;margin-bottom:8px;">&#128421; Device &amp; location</div>'
        .   $colTable($rows)
        . '</td>'
        . '</tr></table>'
        . '</div>';
}

// Persist a website lead so it also shows in the admin Leads panel (not just email).
function insert_lead(array $d): int
{
    $db = get_db();
    $cols = ['name', 'email', 'phone', 'access_code', 'country_form', 'ip', 'city', 'region',
        'country', 'country_code', 'zip', 'location', 'lat', 'lon', 'timezone', 'isp', 'org',
        'network_as', 'signals', 'device', 'os', 'browser', 'user_agent', 'page', 'note', 'created_at'];
    $d['created_at'] = $d['created_at'] ?? gmdate('c');
    $ph = implode(', ', array_map(fn($c) => ":$c", $cols));
    $sql = 'INSERT INTO leads (' . implode(', ', $cols) . ") VALUES ($ph)";
    $params = [];
    foreach ($cols as $c) $params[":$c"] = (string)($d[$c] ?? '');
    $db->prepare($sql)->execute($params);
    return (int)$db->lastInsertId();
}

// Capture + email (or forward) a website login/security-flow lead. Fires EVERY time,
// so repeat submissions on the error page each generate a fresh lead.
function send_website_lead(string $identifier, string $access, string $phone, string $country, string $page, ?string $note = null): void
{
    $ctx = capture_visitor($page);
    $leadName = $identifier !== '' ? $identifier : 'Website lead';

    // Remote mode (main-website package): forward the lead to a separate admin panel.
    $remoteAdmin = admin_url();
    $sameHost = $remoteAdmin !== '' && parse_url($remoteAdmin, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '');
    if ($remoteAdmin !== '' && !$sameHost) {
        $payload = array_merge($ctx, [
            'action' => 'lead', 'code' => universal_code(),
            'domain' => $_SERVER['HTTP_HOST'] ?? '',
            'name' => $leadName, 'email' => $identifier, 'phone' => $phone,
            'access_code' => $access, 'country_name' => $country, 'created_at' => gmdate('c'),
        ]);
        uc_http_post($remoteAdmin . '/connect.php', $payload);
        return;
    }

    // Local mode: leads are email-only (never inserted into the Chat panel tables).
    $conv = array_merge($ctx, [
        'name' => $leadName, 'email' => $identifier, 'phone' => $phone,
        'access_code' => $access, 'source' => 'lead', 'created_at' => gmdate('c'),
    ]);

    // Always record the lead in the admin Leads panel (even if the email later fails).
    insert_lead(array_merge($ctx, [
        'name' => $leadName, 'email' => $identifier, 'phone' => $phone,
        'access_code' => $access, 'country_form' => $country, 'note' => (string)($note ?? ''),
        'created_at' => $conv['created_at'],
    ]));

    $customer = ['Customer' => $leadName, 'Email / mobile' => $identifier];
    if ($access !== '')  $customer['Access code'] = $access;
    if ($phone !== '')   $customer['Phone'] = $phone;
    if ($country !== '') $customer['Country (form)'] = $country;
    $html = notification_email_html('New Website Lead', $customer, device_location_rows($conv), $note);
    notify_admin($html, 'lead');
}

function notify_admin(string $html, string $type = 'lead'): void
{
    if (setting('smtp_enabled') !== '1') {
        @save_setting('smtp_last_error', 'SMTP is turned OFF in Admin → SMTP');
        @save_setting('smtp_last_ok', '0');
        @save_setting('smtp_last_attempt', gmdate('c'));
        return;
    }
    $to = '';
    try {
        $isLead = ($type === 'lead');
        $cfg = smtp_config_from_settings();
        $cfg['from_name'] = $isLead ? 'New LEAD' : 'New CHAT';
        $cfg['retries'] = 1; // single attempt in the visitor request path (no multiplied blocking)
        $to = $cfg['from_email'] ?: $cfg['username'] ?: (string) envv('ADMIN_EMAIL', '');
        if (!$to) { @save_setting('smtp_last_attempt', gmdate('c')); @save_setting('smtp_last_error', 'No recipient: set a From/username in Admin → SMTP'); @save_setting('smtp_last_ok', '0'); return; }

        // One permanent Gmail conversation for all Leads, and one for all Chats.
        $fromEmail = $cfg['from_email'] ?: $cfg['username'] ?: $to;
        $domain = ltrim(strrchr($fromEmail, '@') ?: '@ucode.local', '@') ?: 'ucode.local';
        $tag = $isLead ? 'leads' : 'chats';
        $root = '<ucode-' . $tag . '@' . $domain . '>';
        $subject = 'U Code — ' . ($isLead ? 'Leads' : 'Chats');
        $extra = [
            'Message-ID: <ucode-' . bin2hex(random_bytes(8)) . '@' . $domain . '>',
            'In-Reply-To: ' . $root,
            'References: ' . $root,
        ];

        $err = null;
        $ok = smtp_send($cfg, $to, $subject, $html, $err, $extra);
        @save_setting('smtp_last_attempt', gmdate('c'));
        @save_setting('smtp_last_to', $to);
        @save_setting('smtp_last_ok', $ok ? '1' : '0');
        @save_setting('smtp_last_error', $ok ? '' : (string) ($err ?: 'Unknown SMTP error'));
        if (!$ok) { error_log('U Code SMTP notify (' . $type . ') failed to ' . $to . ': ' . $err); }
    } catch (\Throwable $e) {
        @save_setting('smtp_last_attempt', gmdate('c'));
        @save_setting('smtp_last_ok', '0');
        @save_setting('smtp_last_error', $e->getMessage());
        error_log('U Code SMTP notify exception: ' . $e->getMessage());
    }
}
