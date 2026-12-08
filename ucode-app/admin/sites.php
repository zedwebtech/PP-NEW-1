<?php
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/../includes/api.php';
admin_require();
$db = get_db();

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    $act = $_POST['act'] ?? '';
    if ($act === 'add') {
        $name = trim($_POST['name'] ?? '');
        $domain = normalize_domain($_POST['domain'] ?? '');
        if ($domain !== '') {
            $site = create_site($name ?: $domain, $domain);
            $res = verify_remote_site($domain);
            set_site_verify((int)$site['id'], $res['ok'], $res['error']);
            $flash = $res['ok'] ? 'Website connected — universal code detected.' : ('Domain added, but ' . $res['error']);
        }
    } elseif ($act === 'verify') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $db->prepare('SELECT * FROM sites WHERE id = :i'); $st->execute([':i' => $id]);
        if ($s = $st->fetch()) {
            $res = verify_remote_site($s['domain']);
            set_site_verify($id, $res['ok'], $res['error']);
            $flash = $res['ok'] ? 'Connected — universal code detected.' : $res['error'];
        }
    } elseif ($act === 'delete') {
        $db->prepare('DELETE FROM sites WHERE id = :i')->execute([':i' => (int)($_POST['id'] ?? 0)]);
        $flash = 'Website disconnected.';
    }
    $_SESSION['sites_flash'] = $flash;
    header('Location: sites.php');
    exit;
}
if (!empty($_SESSION['sites_flash'])) { $flash = $_SESSION['sites_flash']; unset($_SESSION['sites_flash']); }

$sites = $db->query('SELECT * FROM sites ORDER BY id DESC')->fetchAll();
$code = universal_code();

// Green if the code was verified OR a heartbeat was received within the last 15 minutes.
function site_is_connected(array $s): bool
{
    $recent = function ($iso) { $t = $iso ? strtotime($iso) : 0; return $t && (time() - $t) <= 900; };
    return $recent($s['verified'] ?? '') || $recent($s['last_seen'] ?? '');
}

admin_head('sites', 'Connected Sites');
?>
<div class="ad-page-head">
  <h1>Connected Sites</h1>
  <p>Just type a domain below. Upload the <b>main-website package</b> (with the universal code) to that domain and it connects automatically — no snippet to paste. If the universal code isn't found on the domain, it stays red with an error.</p>
</div>

<?php if ($flash): ?><div class="ad-toast" data-testid="sites-flash"><?= e($flash) ?></div><?php endif; ?>

<form method="post" class="ad-card ad-form" style="max-width:640px;margin-bottom:24px;" data-testid="site-add-form">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="act" value="add">
  <label>Website / Domain</label>
  <input type="text" name="domain" placeholder="example.com" data-testid="site-domain" required>
  <label>Label <em>(optional)</em></label>
  <input type="text" name="name" placeholder="My marketing site" data-testid="site-name">
  <div><button type="submit" class="ad-btn" data-testid="site-connect">Connect Website</button></div>
</form>

<?php foreach ($sites as $s):
    $connected = site_is_connected($s);
    $err = trim($s['verify_error'] ?? '');
?>
  <div class="ad-card ad-site <?= $connected ? 'connected' : '' ?>" data-testid="site-<?= (int)$s['id'] ?>">
    <div class="ad-site-head">
      <div>
        <span class="ad-dot <?= $connected ? 'green' : 'idle' ?>"></span>
        <b><?= e($s['domain']) ?></b>
        <span class="ad-site-name"><?= e($s['name']) ?></span>
      </div>
      <div class="ad-site-status <?= $connected ? 'connected' : 'error' ?>" data-testid="site-status-<?= (int)$s['id'] ?>">
        <?= $connected ? '● Connected' : '● Not connected' ?>
      </div>
    </div>

    <?php if (!$connected && $err): ?>
      <div class="ad-site-err" data-testid="site-error-<?= (int)$s['id'] ?>" style="margin-top:6px;color:#b91c1c;font-size:13px;background:#fdecec;border:1px solid #f5c6c6;border-radius:8px;padding:8px 12px;"><?= e($err) ?></div>
    <?php elseif ($connected): ?>
      <div class="ad-mini-label" style="margin-top:6px;color:#15803d;">Universal code detected on <?= e($s['domain']) ?> — syncing live.</div>
    <?php endif; ?>

    <div class="ad-site-actions" style="margin-top:14px;">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="act" value="verify"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="ad-btn ad-btn-ghost" data-testid="site-verify-<?= (int)$s['id'] ?>">Check now</button>
      </form>
      <form method="post" onsubmit="return confirm('Disconnect this website?')">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="ad-btn ad-btn-danger" data-testid="site-delete-<?= (int)$s['id'] ?>">Disconnect</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php if (!$sites): ?><div class="ad-card ad-empty">No websites connected yet. Add a domain above to get started.</div><?php endif; ?>
<script>setTimeout(function(){ location.reload(); }, 20000);</script>
<?php admin_foot(); ?>
