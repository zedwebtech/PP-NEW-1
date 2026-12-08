<?php
require_once __DIR__ . '/settings.php';

function dl_store_href(string $slot, string $val): string
{
    $val = trim($val);
    if ($val === '') return '';
    if (preg_match('~^https?://~i', $val)) return $val;
    $q = rawurlencode($val);
    if ($slot === 'android') return 'https://play.google.com/store/search?q=' . $q . '&c=apps';
    if ($slot === 'ios')     return 'https://apps.apple.com/us/search?term=' . $q;
    return $val;
}

// Resolve each platform to its live target href ('' when off / not set).
function download_links(): array
{
    $dir = __DIR__ . '/../data/downloads';
    $defs = ['windows' => 'file', 'mac' => 'file', 'android' => 'store', 'ios' => 'store'];
    $out = [];
    foreach ($defs as $slot => $kind) {
        if (setting('dl_' . $slot . '_enabled', '1') === '0') { $out[$slot] = ''; continue; }
        $url = trim((string)setting('dl_' . $slot . '_url', ''));
        if ($kind === 'file') {
            $file = $dir . '/' . ($slot === 'mac' ? 'mac.dmg' : 'windows.exe');
            $out[$slot] = $url !== '' ? $url : (is_file($file) ? 'download.php?os=' . $slot : '');
        } else {
            $out[$slot] = dl_store_href($slot, $url);
        }
    }
    return $out;
}
