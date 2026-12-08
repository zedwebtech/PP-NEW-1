<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';

$os = ($_GET['os'] ?? '') === 'mac' ? 'mac' : 'windows';
$dir = __DIR__ . '/data/downloads';
$file = $dir . '/' . ($os === 'mac' ? 'mac.dmg' : 'windows.exe');
$name = setting('dl_' . $os . '_name', $os === 'mac' ? 'app.dmg' : 'app.exe');

if (!is_file($file)) {
    http_response_code(404);
    echo 'This download is not available yet.';
    exit;
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
while (ob_get_level()) ob_end_clean();
readfile($file);
exit;
