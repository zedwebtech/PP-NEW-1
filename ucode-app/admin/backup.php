<?php
require_once __DIR__ . '/inc.php';
admin_require();

$appDir = realpath(__DIR__ . '/..');
$dbFile = $appDir . '/data/app.db';

// Stream a compact, consistent copy of ONLY the SQLite database. This keeps the
// download tiny (it holds just your data, not the app code) and it never grows
// unless real chats/leads are added — exactly what a lean, repeatable backup needs.
if (($_GET['action'] ?? '') === 'download') {
    $ts  = gmdate('Ymd-His');
    $tmp = rtrim(sys_get_temp_dir(), '/') . '/ucode-db-' . $ts . '-' . bin2hex(random_bytes(4)) . '.db';
    @unlink($tmp);

    $ok = false;
    try {
        // VACUUM INTO writes a fresh, defragmented snapshot — smallest possible file.
        $db = get_db();
        $db->exec('VACUUM INTO ' . $db->quote($tmp));
        $ok = is_file($tmp) && filesize($tmp) > 0;
    } catch (\Throwable $e) {
        // Fallback: a plain copy of the live database file.
        $ok = @copy($dbFile, $tmp) && is_file($tmp) && filesize($tmp) > 0;
    }

    if (!$ok) {
        http_response_code(500);
        echo 'Backup could not be created on this server.';
        exit;
    }

    $name = 'ucode-database-' . $ts . '.db';
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    while (ob_get_level()) { ob_end_clean(); }
    readfile($tmp);
    @unlink($tmp);
    exit;
}

$db = get_db();
$convCount = (int) $db->query("SELECT COUNT(*) FROM conversations WHERE COALESCE(source,'chat')!='lead'")->fetchColumn();
$leadCount = (int) $db->query('SELECT COUNT(*) FROM leads')->fetchColumn();
$msgCount  = (int) $db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$dbSize = is_file($dbFile) ? filesize($dbFile) : 0;
function human_size(int $b): string { if ($b < 1024) return $b . ' B'; if ($b < 1048576) return round($b / 1024, 1) . ' KB'; return round($b / 1048576, 1) . ' MB'; }

admin_head('backup', 'Backup');
?>
<div class="ad-page-head">
  <h1>Backup &amp; Restore</h1>
  <p>Download a compact copy of your database — every chat, message, lead, agent and setting — as a single small file. It holds only your data (not the app code), so the download stays tiny and grows only as real chats and leads come in.</p>
</div>

<div class="ad-card" style="max-width:720px;" data-testid="backup-card">
  <div class="ad-stats" style="margin-bottom:20px;">
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-chats"><?= $convCount ?></div><div class="ad-stat-label">Chats</div></div>
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-leads"><?= $leadCount ?></div><div class="ad-stat-label">Leads</div></div>
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-messages"><?= $msgCount ?></div><div class="ad-stat-label">Messages</div></div>
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-dbsize"><?= human_size($dbSize) ?></div><div class="ad-stat-label">Backup size</div></div>
  </div>

  <a href="backup.php?action=download" class="ad-btn" data-testid="backup-download-btn" style="display:inline-flex;align-items:center;gap:9px;font-size:15px;padding:13px 22px;text-decoration:none;">
    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
    Download database backup
  </a>

  <div style="margin-top:20px;padding:16px 18px;background:#f5f6ff;border:1px solid #e3e5ff;border-radius:12px;font-size:13.5px;color:#334155;line-height:1.6;">
    <strong>What you get:</strong> one small <code>.db</code> file (your SQLite database with all chats, messages, leads, agents and settings). Because the app code is <em>not</em> included, this file never bloats over time.<br>
    <strong>To restore / move host:</strong> upload the app code to the new site as usual, then drop this file into the <code>data/</code> folder renamed to <code>app.db</code> (replacing the empty one). Your data comes back exactly as it was.
  </div>
</div>
<?php admin_foot(); ?>
