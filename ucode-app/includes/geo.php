<?php
// Visitor IP / geo / user-agent helpers.

function client_ip(): string
{
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if ($ip !== '') return $ip;
        }
    }
    return '';
}

function parse_user_agent(string $ua): array
{
    $device = 'Desktop';
    if (preg_match('/iPad|Tablet/i', $ua)) $device = 'Tablet';
    elseif (preg_match('/Mobile|Android|iPhone/i', $ua)) $device = 'Mobile';

    $os = 'Unknown';
    if (preg_match('/Windows NT 10/i', $ua)) $os = 'Windows 10/11';
    elseif (preg_match('/Windows/i', $ua)) $os = 'Windows';
    elseif (preg_match('/Android/i', $ua)) $os = 'Android';
    elseif (preg_match('/iPhone|iPad|iOS/i', $ua)) $os = 'iOS';
    elseif (preg_match('/Mac OS X/i', $ua)) $os = 'macOS';
    elseif (preg_match('/Linux/i', $ua)) $os = 'Linux';

    $browser = 'Unknown';
    if (preg_match('/Edg/i', $ua)) $browser = 'Edge';
    elseif (preg_match('/OPR|Opera/i', $ua)) $browser = 'Opera';
    elseif (preg_match('/Chrome\/([0-9.]+)/i', $ua, $m)) $browser = 'Chrome' . (isset($m[1]) ? ' ' . $m[1] : '');
    elseif (preg_match('/Firefox\/([0-9.]+)/i', $ua, $m)) $browser = 'Firefox' . (isset($m[1]) ? ' ' . $m[1] : '');
    elseif (preg_match('/Version\/([0-9.]+).*Safari/i', $ua, $m)) $browser = 'Safari' . (isset($m[1]) ? ' ' . $m[1] : '');
    elseif (preg_match('/Safari/i', $ua)) $browser = 'Safari';

    return ['device' => $device, 'os' => $os, 'browser' => $browser];
}

function geo_lookup(string $ip): array
{
    $empty = [
        'city' => '', 'region' => '', 'country' => '', 'country_code' => '', 'zip' => '',
        'isp' => '', 'org' => '', 'network_as' => '', 'timezone' => '',
        'lat' => '', 'lon' => '', 'location' => '', 'signals' => '',
    ];
    if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return $empty;
    }
    $fields = 'status,country,countryCode,region,regionName,city,zip,lat,lon,timezone,isp,org,as,mobile,proxy,hosting,query';
    $url = 'http://ip-api.com/json/' . urlencode($ip) . '?fields=' . $fields;
    $ctx = stream_context_create(['http' => ['timeout' => 2.5]]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) return $empty;
    $d = json_decode($raw, true);
    if (!is_array($d) || ($d['status'] ?? '') !== 'success') return $empty;

    $city = $d['city'] ?? '';
    $region = $d['regionName'] ?? '';
    $country = $d['country'] ?? '';
    $parts = array_filter([$city, $region, $country]);

    $sig = [];
    if (!empty($d['hosting'])) $sig[] = 'Datacenter/Hosting';
    if (!empty($d['proxy'])) $sig[] = 'Proxy/VPN';
    if (!empty($d['mobile'])) $sig[] = 'Mobile';
    if (!$sig) $sig[] = 'Residential/Business';

    return [
        'city' => $city,
        'region' => $region,
        'country' => $country,
        'country_code' => $d['countryCode'] ?? '',
        'zip' => $d['zip'] ?? '',
        'isp' => $d['isp'] ?? '',
        'org' => $d['org'] ?? '',
        'network_as' => $d['as'] ?? '',
        'timezone' => $d['timezone'] ?? '',
        'lat' => isset($d['lat']) ? (string)$d['lat'] : '',
        'lon' => isset($d['lon']) ? (string)$d['lon'] : '',
        'location' => implode(', ', $parts),
        'signals' => implode(', ', $sig),
    ];
}
