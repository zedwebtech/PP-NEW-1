<?php
require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/downloads.php';

$company = setting('company_name', 'U code');
$links = download_links();

// Build each platform's live state.
$icons = [
    'windows' => '<path d="M3 5.5 10.5 4.3V11H3zM10.5 12v6.7L3 17.5V12zM11.8 4.1 21 2.8V11h-9.2zM21 12v8.2l-9.2-1.3V12z"/>',
    'mac'     => '<path d="M16.4 12.9c0-2 1.6-3 1.7-3-.9-1.4-2.4-1.5-2.9-1.6-1.2-.1-2.4.7-3 .7s-1.6-.7-2.6-.7c-1.3 0-2.6.8-3.2 2-1.4 2.4-.4 6 1 8 .7.9 1.4 2 2.5 2 1 0 1.3-.6 2.6-.6s1.5.6 2.6.6 1.7-.9 2.4-1.8c.7-1 1-2 1-2.1 0 0-1.9-.7-1.9-2.9zM14.6 6.3c.5-.7.9-1.6.8-2.6-.8 0-1.8.6-2.4 1.3-.5.6-1 1.5-.8 2.5.9.1 1.8-.5 2.4-1.2z"/>',
    'android' => '<path d="M5 9a1 1 0 0 1 1 1v5a1 1 0 0 1-2 0v-5a1 1 0 0 1 1-1zm14 0a1 1 0 0 1 1 1v5a1 1 0 0 1-2 0v-5a1 1 0 0 1 1-1zM7 9h10v8a1 1 0 0 1-1 1h-1v2a1 1 0 0 1-2 0v-2h-2v2a1 1 0 0 1-2 0v-2H8a1 1 0 0 1-1-1zM8.5 3l1 1.7M15.5 3l-1 1.7M7 8a5 5 0 0 1 10 0z"/>',
    'ios'     => '<path d="M16.4 12.9c0-2 1.6-3 1.7-3-.9-1.4-2.4-1.5-2.9-1.6-1.2-.1-2.4.7-3 .7s-1.6-.7-2.6-.7c-1.3 0-2.6.8-3.2 2-1.4 2.4-.4 6 1 8 .7.9 1.4 2 2.5 2 1 0 1.3-.6 2.6-.6s1.5.6 2.6.6 1.7-.9 2.4-1.8c.7-1 1-2 1-2.1 0 0-1.9-.7-1.9-2.9zM14.6 6.3c.5-.7.9-1.6.8-2.6-.8 0-1.8.6-2.4 1.3-.5.6-1 1.5-.8 2.5.9.1 1.8-.5 2.4-1.2z"/>',
    'fill'    => ['mac' => 1, 'ios' => 1],
];

$defs = [
    'windows' => ['Windows', 'Desktop app for Windows', 'Download for Windows'],
    'mac'     => ['macOS', 'Desktop app for macOS', 'Download for macOS'],
    'android' => ['Android', 'Get it on Google Play', 'Open in Play Store'],
    'ios'     => ['iOS', 'Get it on the App Store', 'Open in App Store'],
];

$cards = [];
foreach ($defs as $slot => [$label, $sub, $cta]) {
    $href = $links[$slot] ?? '';
    if ($href === '') continue;   // off or nothing set
    $cards[$slot] = ['label' => $label, 'sub' => $sub, 'cta' => $cta, 'href' => $href];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Get support — <?= e($company) ?></title>
  <style>
    *{box-sizing:border-box}
    body{margin:0;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:radial-gradient(1200px 600px at 50% -10%,#1e293b,#0b1220);color:#e5e7eb;min-height:100vh}
    .wrap{max-width:980px;margin:0 auto;padding:52px 20px 72px}
    .brand{text-align:center;font-size:24px;font-weight:800;margin-bottom:26px}
    h1{font-size:32px;text-align:center;margin:0 0 8px;letter-spacing:-.02em}
    .sub{text-align:center;color:#94a3b8;font-size:15px;margin:0 auto 36px;max-width:560px;line-height:1.6}
    .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:18px}
    .card{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:20px;padding:26px 20px;text-align:center;transition:transform .18s ease,border-color .18s ease}
    .card:hover{transform:translateY(-4px);border-color:rgba(59,130,246,.6)}
    .ico{width:54px;height:54px;margin:0 auto 14px;color:#93c5fd}
    .card h2{font-size:19px;margin:0 0 4px}
    .meta{color:#94a3b8;font-size:12.5px;margin:0 0 18px;min-height:16px}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:13px 14px;border-radius:12px;
      font-size:14px;font-weight:800;text-decoration:none;color:#fff;
      background:linear-gradient(135deg,#3b82f6,#1d4ed8);box-shadow:0 10px 24px rgba(37,99,235,.35);transition:transform .16s ease,box-shadow .16s ease}
    .btn:hover{transform:translateY(-2px);box-shadow:0 16px 34px rgba(37,99,235,.45)}
    .empty{text-align:center;color:#94a3b8;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:18px;padding:34px;max-width:520px;margin:0 auto}
    @media(max-width:520px){h1{font-size:26px}.wrap{padding:38px 16px 60px}}
  </style>
  <?= favicon_link() ?>
</head>
<body>
  <div class="wrap">
    <div class="brand"><?= e($company) ?></div>
    <h1>Download the support app</h1>
    <p class="sub">Get connected with our support team faster. Choose your device below to install the helper and let an agent assist you directly.</p>

    <?php if (!$cards): ?>
      <div class="empty" data-testid="downloads-empty">Downloads are being set up. Please check back shortly.</div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($cards as $slot => $c):
        ?>
          <div class="card" data-testid="download-card-<?= $slot ?>">
            <div class="ico"><svg viewBox="0 0 24 24" <?= isset($icons['fill'][$slot]) ? 'fill="currentColor"' : 'fill="none" stroke="currentColor" stroke-width="1.6"' ?> width="54" height="54"><?= $icons[$slot] ?></svg></div>
            <h2><?= e($c['label']) ?></h2>
            <p class="meta"><?= e($c['sub']) ?></p>
            <a class="btn" data-testid="download-<?= $slot ?>" href="<?= e($c['href']) ?>" target="_blank" rel="noopener">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="17" height="17"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
              <?= e($c['cta']) ?>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
