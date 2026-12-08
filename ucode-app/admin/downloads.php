<?php
require_once __DIR__ . '/inc.php';
admin_require();

$dir = __DIR__ . '/../data/downloads';
if (!is_dir($dir)) @mkdir($dir, 0775, true);

$msgOk = '';
$msgErr = '';
$fileSlots = ['windows' => 'exe', 'mac' => 'dmg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    $slot = $_POST['slot'] ?? '';
    if (!in_array($slot, ['windows', 'mac', 'android', 'ios'], true)) $slot = '';

    if ($slot && isset($_POST['toggle'])) {
        $cur = setting('dl_' . $slot . '_enabled', '1');
        $new = $cur === '0' ? '1' : '0';
        save_setting('dl_' . $slot . '_enabled', $new);
        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'enabled' => $new === '1']);
            exit;
        }
        $msgOk = 'Visibility updated.';
    } elseif ($slot && isset($_POST['remove']) && isset($fileSlots[$slot])) {
        @unlink($dir . '/' . ($slot === 'mac' ? 'mac.dmg' : 'windows.exe'));
        save_setting('dl_' . $slot . '_name', '');
        $msgOk = ucfirst($slot) . ' file removed.';
    } elseif ($slot && isset($_POST['save_url'])) {
        $url = trim((string)($_POST['url'] ?? ''));
        save_setting('dl_' . $slot . '_url', $url);
        $isStore = in_array($slot, ['android', 'ios'], true);
        $msgOk = $url === '' ? 'Cleared.' : ($isStore ? ($slot . ' app name saved.') : ($slot . ' link saved.'));
    } elseif ($slot && isset($fileSlots[$slot]) && !empty($_FILES['file']['name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
        $f = $_FILES['file'];
        $ext = $fileSlots[$slot];
        $dest = $dir . '/' . ($slot === 'mac' ? 'mac.dmg' : 'windows.exe');
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $msgErr = 'Upload failed (code ' . (int)$f['error'] . ') — file may exceed the server limit.';
        } elseif (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== $ext) {
            $msgErr = 'Please upload a .' . $ext . ' file.';
        } elseif (!move_uploaded_file($f['tmp_name'], $dest)) {
            $msgErr = 'Could not save the file (check data/downloads permissions).';
        } else {
            save_setting('dl_' . $slot . '_name', basename($f['name']));
            save_setting('dl_' . $slot . '_time', gmdate('Y-m-d H:i'));
            $msgOk = ucfirst($slot) . ' app uploaded.';
        }
    }
}

$defs = [
    'windows' => ['Windows', 'file', 'exe'],
    'mac'     => ['macOS', 'file', 'dmg'],
    'android' => ['Android', 'store', ''],
    'ios'     => ['iOS', 'store', ''],
];

admin_head('downloads', 'App Downloads');
?>
<div class="ad-page-head">
  <h1>App Downloads</h1>
  <p>Set what the "Connect to Server" button offers. <strong>Desktop (Windows / macOS)</strong> takes a download <strong>link</strong> to the installer. <strong>Mobile (Android / iOS)</strong> takes just the <strong>app name</strong> (e.g. <strong>AnyDesk</strong>) — tapping opens that app in the Play Store / App Store. Use the toggle to show or hide each option live.</p>
</div>
<?php if ($msgOk): ?><div class="ad-toast" data-testid="dl-ok"><?= e($msgOk) ?></div><?php endif; ?>
<?php if ($msgErr): ?><div class="ad-alert" data-testid="dl-err"><?= e($msgErr) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:8px" class="dl-grid">
  <?php foreach ($defs as $slot => [$label, $kind, $ext]):
    $enabled = setting('dl_' . $slot . '_enabled', '1') !== '0';
    $url = setting('dl_' . $slot . '_url', '');
    $hasSource = $url !== '';
  ?>
  <div class="ad-card" data-testid="dl-card-<?= $slot ?>">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px">
      <div style="font-size:17px;font-weight:800;color:#0f172a"><?= e($label) ?></div>
      <button type="button" class="dl-switch <?= $enabled ? 'on' : 'off' ?>" data-slot="<?= $slot ?>" data-enabled="<?= $enabled ? '1' : '0' ?>"
        data-csrf="<?= e(csrf_token()) ?>" data-testid="dl-toggle-<?= $slot ?>" aria-pressed="<?= $enabled ? 'true' : 'false' ?>">
        <span class="dl-dot"></span><span class="dl-label"><?= $enabled ? 'ON' : 'OFF' ?></span>
      </button>
    </div>
    <div style="font-size:12.5px;color:<?= $hasSource ? '#16a34a' : '#94a3b8' ?>;font-weight:700;margin-bottom:12px">
      <?= $url !== '' ? '● ' . ($kind === 'store' ? 'App name set' : 'Link set') : '○ Nothing set yet' ?>
    </div>

    <form method="post" data-testid="dl-urlform-<?= $slot ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="slot" value="<?= $slot ?>">
      <input type="text" name="url" value="<?= e($url) ?>" data-testid="dl-url-<?= $slot ?>"
        placeholder="<?= $kind === 'store' ? 'App name (e.g. AnyDesk)' : 'https://…/app.' . $ext ?>"
        style="width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:10px">
      <button type="submit" name="save_url" value="1" class="ad-btn" data-testid="dl-savelink-<?= $slot ?>" style="width:100%"><?= $kind === 'store' ? 'Save app name' : 'Save download link' ?></button>
    </form>
  </div>
  <?php endforeach; ?>
</div>
<style>
@media(max-width:760px){.dl-grid{grid-template-columns:1fr!important}}
.dl-switch{display:inline-flex;align-items:center;gap:8px;border:0;cursor:pointer;font-weight:800;font-size:12px;padding:7px 14px 7px 11px;border-radius:20px;transition:background .15s ease,color .15s ease,opacity .15s ease}
.dl-switch .dl-dot{width:9px;height:9px;border-radius:50%;background:currentColor;box-shadow:0 0 0 3px rgba(255,255,255,.5) inset}
.dl-switch.on{background:#dcfce7;color:#15803d}
.dl-switch.off{background:#fee2e2;color:#dc2626}
.dl-switch:hover{filter:brightness(.97)}
.dl-switch[disabled]{opacity:.5;cursor:wait}
</style>
<script>
document.querySelectorAll('.dl-switch').forEach(function(btn){
  btn.addEventListener('click',function(){
    if(btn.hasAttribute('disabled'))return;
    btn.setAttribute('disabled','');
    var body='ajax=1&toggle=1&slot='+encodeURIComponent(btn.dataset.slot)+'&csrf='+encodeURIComponent(btn.dataset.csrf);
    fetch('downloads.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body,credentials:'same-origin'})
      .then(function(r){return r.json();})
      .then(function(d){
        if(d&&d.ok){
          var on=d.enabled;
          btn.classList.toggle('on',on);btn.classList.toggle('off',!on);
          btn.setAttribute('aria-pressed',on?'true':'false');
          btn.dataset.enabled=on?'1':'0';
          btn.querySelector('.dl-label').textContent=on?'ON':'OFF';
        }
      })
      .catch(function(){})
      .finally(function(){btn.removeAttribute('disabled');});
  });
});
</script>
<?php admin_foot(); ?>
