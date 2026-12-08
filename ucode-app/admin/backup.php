<?php
require_once __DIR__ . '/inc.php';
admin_require();

$appDir = realpath(__DIR__ . '/..'); // /app/php

// Build a full backup zip (code + SQLite database) at $zipPath. Returns true on success.
function build_backup_zip(string $srcDir, string $zipPath): bool
{
    if (!function_exists('shell_exec')) return false;
    // Include everything (incl. data/app.db) except VCS, throwaway sessions and other zips.
    $cmd = 'cd ' . escapeshellarg($srcDir) . ' && zip -rq ' . escapeshellarg($zipPath)
        . ' . -x ".git/*" "data/sessions/*" "downloads/*" "*.zip" 2>&1';
    @shell_exec($cmd);
    return is_file($zipPath) && filesize($zipPath) > 0;
}

if (($_GET['action'] ?? '') === 'download') {
    $ts = gmdate('Ymd-His');
    $zipPath = rtrim(sys_get_temp_dir(), '/') . '/ucode-backup-' . $ts . '-' . bin2hex(random_bytes(4)) . '.zip';
    @unlink($zipPath);
    if (!build_backup_zip($appDir, $zipPath)) {
        http_response_code(500);
        echo 'Backup could not be created on this server.';
        exit;
    }
    $name = 'ucode-backup-' . $ts . '.zip';
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    while (ob_get_level()) { ob_end_clean(); }
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

$db = get_db();
$convCount = (int) $db->query("SELECT COUNT(*) FROM conversations WHERE COALESCE(source,'chat')!='lead'")->fetchColumn();
$msgCount  = (int) $db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$agentCount = (int) $db->query('SELECT COUNT(*) FROM agents')->fetchColumn();
$dbFile = $appDir . '/data/app.db';
$dbSize = is_file($dbFile) ? filesize($dbFile) : 0;
function human_size(int $b): string { if ($b < 1024) return $b . ' B'; if ($b < 1048576) return round($b / 1024, 1) . ' KB'; return round($b / 1048576, 1) . ' MB'; }

admin_head('backup', 'Backup');
?>
<div class="ad-page-head">
  <h1>Backup &amp; Restore</h1>
  <p>Download your entire site — all code <b>plus the live database</b> (every customer chat, message, agent and setting) — as a single zip. Do this before moving to a new domain or host so you never lose data.</p>
</div>

<div class="ad-card" style="max-width:720px;" data-testid="backup-card">
  <div class="ad-stats" style="margin-bottom:18px;">
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-chats"><?= $convCount ?></div><div class="ad-stat-label">Chats</div></div>
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-messages"><?= $msgCount ?></div><div class="ad-stat-label">Messages</div></div>
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-agents"><?= $agentCount ?></div><div class="ad-stat-label">Agents</div></div>
    <div class="ad-stat"><div class="ad-stat-num" data-testid="backup-dbsize"><?= human_size($dbSize) ?></div><div class="ad-stat-label">Database size</div></div>
  </div>

  <a href="backup.php?action=download" class="ad-btn" data-testid="backup-download-btn" style="display:inline-flex;align-items:center;gap:9px;font-size:15px;padding:13px 22px;text-decoration:none;">
    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
    Download full backup (with database)
  </a>

  <div style="margin-top:20px;padding:16px 18px;background:#f1f6ff;border:1px solid #d6e6ff;border-radius:12px;font-size:13.5px;color:#334155;line-height:1.6;">
    <strong>What's inside:</strong> the complete app files and <code>data/app.db</code> (your SQLite database with all chats, messages, agents and settings).<br>
    <strong>To move to a new domain / restore:</strong> upload &amp; extract this zip into the new site's document root (keep the <code>data/</code> folder), set PHP 8.1/8.2 with <code>pdo_sqlite, curl, mbstring</code>, and make <code>data/</code> writable. Your data comes back exactly as it was — nothing is lost.
  </div>
</div>
<?php admin_foot(); ?>
