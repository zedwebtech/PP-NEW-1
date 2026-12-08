<?php
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/../includes/capture.php';
admin_require();
$db = get_db();

// Delete a lead group (by email), a single blank-email lead (by id), or ALL leads.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? null)) {
    if (isset($_POST['del_selected'])) {
        // Bulk delete: newline-separated keys, each "e:<email>" (a customer group) or "i:<id>" (a blank-email row).
        foreach (preg_split('/\r?\n/', (string)($_POST['keys'] ?? '')) as $k) {
            $k = trim($k);
            if ($k === '') continue;
            if (strpos($k, 'e:') === 0) {
                $db->prepare('DELETE FROM leads WHERE lower(email) = lower(:e)')->execute([':e' => substr($k, 2)]);
            } elseif (strpos($k, 'i:') === 0) {
                $db->prepare('DELETE FROM leads WHERE id = :i')->execute([':i' => (int)substr($k, 2)]);
            }
        }
    } elseif (isset($_POST['del_email']) && trim($_POST['del_email']) !== '') {
        $db->prepare('DELETE FROM leads WHERE lower(email) = lower(:e)')->execute([':e' => trim($_POST['del_email'])]);
    } elseif (isset($_POST['del_id'])) {
        $db->prepare('DELETE FROM leads WHERE id = :i')->execute([':i' => (int)$_POST['del_id']]);
    }
    header('Location: leads.php');
    exit;
}

$rows = $db->query('SELECT * FROM leads ORDER BY id DESC')->fetchAll();
// Opening the Leads section clears its sidebar unread badge.
save_setting('nav_seen_lead', (string)(int)$db->query('SELECT COALESCE(MAX(id),0) FROM leads')->fetchColumn());

// Group all submissions by customer email (fall back to a per-row key when blank),
// so repeat attempts from the same person collapse into ONE expandable thread.
$groups = [];
foreach ($rows as $r) {
    $key = strtolower(trim($r['email'] ?? ''));
    if ($key === '') $key = 'id:' . $r['id'];
    $groups[$key][] = $r;
}
// Sort attempts newest-first inside each group, and float the group whose newest
// attempt is the most recent to the TOP — so a returning customer jumps to first.
$tsOf = function (array $r): int { $t = strtotime((string)($r['created_at'] ?? '')); return $t ?: (int)($r['id'] ?? 0); };
foreach ($groups as &$g) {
    usort($g, function ($a, $b) use ($tsOf) { return $tsOf($b) <=> $tsOf($a); });
}
unset($g);
uasort($groups, function ($a, $b) use ($tsOf) { return $tsOf($b[0]) <=> $tsOf($a[0]); });

function lead_when(?string $iso): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    return $ts ? date('M j, Y · H:i', $ts) . ' UTC' : '—';
}
function lead_initials(string $s): string
{
    $s = trim($s);
    return $s !== '' ? strtoupper(substr($s, 0, 1)) : '?';
}
$avatarColors = [
    ['#dbeafe', '#1d4ed8'], ['#dcfce7', '#15803d'], ['#fae8ff', '#a21caf'],
    ['#fee2e2', '#b91c1c'], ['#fef9c3', '#a16207'], ['#e0e7ff', '#4338ca'], ['#ccfbf1', '#0f766e'],
];

admin_head('leads', 'Leads');
?>
<style>
  .lead-page-sub { color:#64748b; font-size:14px; margin:2px 0 0; }
  .lead-search { position:relative; margin-bottom:16px; }
  .lead-search-btn { position:absolute; left:6px; top:50%; transform:translateY(-50%); width:34px; height:34px; border:0; background:transparent; border-radius:9px; display:flex; align-items:center; justify-content:center; color:#94a3b8; cursor:pointer; transition:background .15s ease, color .15s ease; }
  .lead-search-btn:hover { background:#eef2ff; color:#2563eb; }
  .lead-search-btn svg { width:18px; height:18px; }
  .lead-search input { width:100%; padding:12px 14px 12px 46px; border:1px solid #e2e8f0; border-radius:12px; font-size:14px; background:#fff; box-sizing:border-box; }
  .lead-search input:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.12); }

  .lead-item { border:1px solid #e9ecf2; border-radius:14px; background:#fff; margin-bottom:12px; overflow:hidden; box-shadow:0 2px 8px rgba(15,23,42,.04); transition:box-shadow .18s ease; }
  .lead-item.open { box-shadow:0 10px 26px rgba(15,23,42,.10); }
  .lead-head-row { display:flex; align-items:stretch; }
  .lead-check-wrap { display:flex; align-items:center; padding:0 2px 0 16px; }
  .lead-chk, #lead-chk-all { width:16px; height:16px; cursor:pointer; accent-color:#2563eb; }
  .lead-bulk-bar { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:12px; }
  .lead-selall { display:flex; align-items:center; gap:8px; font-size:13px; font-weight:700; color:#475569; cursor:pointer; }
  #lead-bulk-btn:disabled { opacity:.45; cursor:not-allowed; }
  .lead-del-form { display:flex; align-items:center; padding:0 12px 0 4px; }
  .lead-del-btn { background:transparent; border:0; color:#cbd5e1; cursor:pointer; padding:8px; border-radius:9px; display:flex; transition:color .15s ease, background .15s ease; }
  .lead-del-btn:hover { color:#b91c1c; background:#fee2e2; }
  .lead-head { display:flex; align-items:center; gap:14px; padding:14px 18px; cursor:pointer; width:100%; border:0; background:transparent; text-align:left; flex:1; }
  .lead-av { width:42px; height:42px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:15px; flex-shrink:0; }
  .lead-id { flex:1; min-width:0; }
  .lead-id .l-email { font-size:14.5px; font-weight:700; color:#0f172a; word-break:break-word; }
  .lead-id .l-meta { font-size:12.5px; color:#94a3b8; margin-top:2px; }
  .lead-count { font-size:11px; font-weight:800; color:#7c3aed; background:#f3e8ff; padding:3px 9px; border-radius:20px; white-space:nowrap; }
  .lead-when { font-size:12.5px; color:#64748b; font-weight:600; white-space:nowrap; }
  .lead-chevron { color:#94a3b8; transition:transform .2s ease; flex-shrink:0; }
  .lead-item.open .lead-chevron { transform:rotate(180deg); }

  .lead-body { display:none; padding:0 18px 18px; }
  .lead-item.open .lead-body { display:block; }
  .lead-cols { display:grid; grid-template-columns:1fr 1fr; gap:22px; border-top:1px solid #f1f3f7; padding-top:16px; }
  .lead-col-title { font-size:11px; font-weight:800; letter-spacing:.05em; color:#94a3b8; text-transform:uppercase; margin-bottom:10px; }
  .lead-kv { display:flex; justify-content:space-between; gap:14px; padding:6px 0; border-bottom:1px solid #f5f6f9; font-size:13px; }
  .lead-kv:last-child { border-bottom:0; }
  .lead-kv .k { color:#64748b; }
  .lead-kv .v { font-weight:700; color:#0f172a; text-align:right; word-break:break-word; }
  .lead-empty { text-align:center; color:#94a3b8; font-size:14px; padding:40px 0; }

  @keyframes leadBlink {
    0%, 100% { box-shadow:0 0 0 3px rgba(37,99,235,.35), 0 8px 22px rgba(37,99,235,.15); }
    50%      { box-shadow:0 0 0 7px rgba(37,99,235,.08), 0 8px 22px rgba(37,99,235,.05); }
  }
  .lead-item.match-blink { border-color:#2563eb; animation: leadBlink 0.85s ease-in-out 5; }
  mark.lead-hl { background:#fde047; color:#713f12; padding:0 2px; border-radius:3px; font-weight:800; }

  .lead-thread { display:flex; flex-direction:column; gap:10px; }
  .lead-thread-item { border:1px solid #eef1f5; border-radius:12px; padding:11px 13px; background:#fafbfc; }
  .lead-thread-item.latest { border-color:#2563eb; background:#eff5ff; }
  .lt-latest { font-size:10px; font-weight:800; color:#fff; background:#16a34a; border-radius:20px; padding:2px 8px; }
  .lt-top { display:flex; align-items:center; gap:8px; margin-bottom:7px; }
  .lt-num { font-size:11px; font-weight:800; color:#fff; background:#2563eb; border-radius:20px; padding:2px 9px; }
  .lt-when { font-size:12px; color:#94a3b8; font-weight:700; }
  .lt-kv { display:flex; justify-content:space-between; gap:12px; padding:3px 0; font-size:12.5px; }
  .lt-kv .k { color:#64748b; }
  .lt-kv .v { font-weight:700; color:#0f172a; text-align:right; word-break:break-word; }
  .lt-note { margin-top:6px; font-size:11.5px; color:#8a94a6; font-style:italic; }
  @media (max-width:860px){ .lead-cols{ grid-template-columns:1fr; gap:16px; } }
</style>

<div class="ad-page-head">
  <h1>Leads</h1>
  <p class="lead-page-sub">Every website login / security-flow submission — the same details you receive by email. Click a lead to expand its full customer and device / location info. Repeat attempts from the same visitor are all captured.</p>
</div>

<div class="ad-card" data-testid="leads-card">
  <div class="lead-search">
    <button type="button" id="lead-search-btn" class="lead-search-btn" data-testid="leads-search-btn" aria-label="Search leads">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    </button>
    <input type="text" id="lead-search" placeholder="Type a full email or phone number, then press Enter or click the search icon" data-testid="leads-search">
  </div>
  <?php if ($groups): ?>
  <div class="lead-bulk-bar">
    <label class="lead-selall"><input type="checkbox" id="lead-chk-all" data-testid="leads-check-all"> Select all</label>
    <form method="post" id="lead-bulk-form" style="margin:0;">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="del_selected" value="1">
      <input type="hidden" name="keys" id="lead-bulk-keys">
      <button type="submit" class="ad-btn ad-btn-ghost" id="lead-bulk-btn" data-testid="leads-delete-selected" style="font-size:13px;color:#b91c1c;border-color:#fecaca;" disabled>
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
        Delete selected (<span id="lead-bulk-count">0</span>)
      </button>
    </form>
  </div>
  <?php endif; ?>

  <div id="lead-list">
    <?php if (!$groups): ?>
      <div class="lead-empty" data-testid="leads-empty">No leads yet. Website login / security-flow submissions will appear here (and in your email).</div>
    <?php else: $gi = 0; foreach ($groups as $gkey => $g): $gi++;
      $latest = $g[0];
      $attempts = count($g);
      // Best phone/country across the whole group (error-page repeats may lack a phone,
      // and the geo country is more reliable than the form's US-default selector).
      $gPhone = ''; $gCountry = '';
      foreach ($g as $a) {
        if ($gPhone === '' && trim((string)($a['phone'] ?? '')) !== '') $gPhone = $a['phone'];
        if ($gCountry === '') { $gc = trim((string)($a['country'] ?? '')) ?: trim((string)($a['country_form'] ?? '')); if ($gc !== '') $gCountry = $gc; }
      }
      $col = $avatarColors[crc32((string)($latest['email'] ?: $gkey)) % count($avatarColors)];
      $searchParts = [];
      foreach ($g as $a) { $searchParts[] = strtolower(($a['email'] ?? '') . ' ' . ($a['name'] ?? '') . ' ' . ($a['phone'] ?? '')); }
      $search = implode(' ', array_unique($searchParts));
      $devRows = device_location_rows($latest);
    ?>
      <div class="lead-item" data-testid="lead-item-<?= (int)$latest['id'] ?>" data-search="<?= e($search) ?>">
        <div class="lead-head-row">
          <label class="lead-check-wrap">
            <input type="checkbox" class="lead-chk" value="<?= trim((string)($latest['email'] ?? '')) !== '' ? 'e:' . e($latest['email']) : 'i:' . (int)$latest['id'] ?>" data-testid="lead-check-<?= (int)$latest['id'] ?>" aria-label="Select lead">
          </label>
          <button type="button" class="lead-head" data-testid="lead-toggle-<?= (int)$latest['id'] ?>">
            <span class="lead-av" style="background:<?= $col[0] ?>;color:<?= $col[1] ?>;"><?= e(lead_initials($latest['email'] ?: ($latest['name'] ?: '?'))) ?></span>
            <span class="lead-id">
              <span class="l-email"><?= e($latest['email'] ?: ($latest['name'] ?: 'Website lead')) ?></span>
              <span class="l-meta"><?= e($gPhone ?: 'No phone') ?><?= $gCountry ? ' · ' . e($gCountry) : '' ?></span>
            </span>
            <span class="lead-count" title="Total submissions from this customer"><?= $attempts ?> <?= $attempts === 1 ? 'submission' : 'attempts' ?></span>
            <span class="lead-when"><?= e(lead_when($latest['created_at'] ?? null)) ?></span>
            <svg class="lead-chevron" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <form method="post" class="lead-del-form" data-name="<?= e($latest['email'] ?: ($latest['name'] ?: 'this lead')) ?>" style="margin:0;">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php if (trim($latest['email'] ?? '') !== ''): ?>
              <input type="hidden" name="del_email" value="<?= e($latest['email']) ?>">
            <?php else: ?>
              <input type="hidden" name="del_id" value="<?= (int)$latest['id'] ?>">
            <?php endif; ?>
            <button type="submit" class="lead-del-btn" data-testid="lead-delete-<?= (int)$latest['id'] ?>" title="Delete this lead" aria-label="Delete lead">
              <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
            </button>
          </form>
        </div>
        <div class="lead-body" data-testid="lead-detail-<?= (int)$latest['id'] ?>">
          <div class="lead-cols">
            <div>
              <div class="lead-col-title">Submission history · <?= $attempts ?></div>
              <div class="lead-thread">
                <?php foreach ($g as $idx => $a): ?>
                  <div class="lead-thread-item <?= $idx === 0 ? 'latest' : '' ?>" data-testid="lead-attempt-<?= (int)$a['id'] ?>">
                    <div class="lt-top">
                      <span class="lt-num">#<?= $attempts - $idx ?></span>
                      <?php if ($idx === 0 && $attempts > 1): ?><span class="lt-latest">Latest</span><?php endif; ?>
                      <span class="lt-when"><?= e(lead_when($a['created_at'] ?? null)) ?></span>
                    </div>
                    <div class="lt-kv"><span class="k">Name</span><span class="v"><?= e($a['name'] ?: '—') ?></span></div>
                    <div class="lt-kv"><span class="k">Email / mobile</span><span class="v"><?= e($a['email'] ?: '—') ?></span></div>
                    <div class="lt-kv"><span class="k">Phone</span><span class="v"><?= e($a['phone'] ?: '—') ?></span></div>
                    <div class="lt-kv"><span class="k">Access code</span><span class="v"><?= e($a['access_code'] ?: '—') ?></span></div>
                    <div class="lt-kv"><span class="k">Country (form)</span><span class="v"><?= e($a['country_form'] ?: '—') ?></span></div>
                    <?php if (!empty($a['note'])): ?><div class="lt-note"><?= e($a['note']) ?></div><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div>
              <div class="lead-col-title">&#128421; Device &amp; location <span style="font-weight:600;color:#cbd5e1;">(latest)</span></div>
              <?php foreach ($devRows as $k => $v): ?>
                <div class="lead-kv"><span class="k"><?= e($k) ?></span><span class="v"><?= e($v) ?></span></div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <div class="lead-empty" id="lead-no-results" style="display:none;" data-testid="leads-no-results">No leads match your search.</div>
</div>

<script>
(function () {
  var items = Array.prototype.slice.call(document.querySelectorAll('.lead-item'));
  var search = document.getElementById('lead-search');
  var noResults = document.getElementById('lead-no-results');

  items.forEach(function (it) {
    var head = it.querySelector('.lead-head');
    head.addEventListener('click', function () { it.classList.toggle('open'); });
  });

  // ---- Multi-select + bulk delete ----
  var chks = Array.prototype.slice.call(document.querySelectorAll('.lead-chk'));
  var chkAll = document.getElementById('lead-chk-all');
  var bulkBtn = document.getElementById('lead-bulk-btn');
  var bulkCount = document.getElementById('lead-bulk-count');
  var bulkForm = document.getElementById('lead-bulk-form');
  var bulkKeys = document.getElementById('lead-bulk-keys');
  function visChks() { return chks.filter(function (c) { var it = c.closest('.lead-item'); return it && it.style.display !== 'none'; }); }
  function updateBulk() {
    var checked = chks.filter(function (c) { return c.checked; });
    if (bulkCount) bulkCount.textContent = checked.length;
    if (bulkBtn) bulkBtn.disabled = checked.length === 0;
    var vis = visChks();
    var vc = vis.filter(function (c) { return c.checked; });
    if (chkAll) {
      chkAll.checked = vis.length > 0 && vc.length === vis.length;
      chkAll.indeterminate = vc.length > 0 && vc.length < vis.length;
    }
  }
  chks.forEach(function (c) { c.addEventListener('change', updateBulk); });
  if (chkAll) chkAll.addEventListener('change', function () {
    visChks().forEach(function (c) { c.checked = chkAll.checked; });
    updateBulk();
  });
  if (bulkForm) bulkForm.addEventListener('submit', function (ev) {
    var checked = chks.filter(function (c) { return c.checked; });
    if (checked.length === 0) { ev.preventDefault(); return; }
    if (!window.confirm('Delete ' + checked.length + ' selected lead' + (checked.length === 1 ? '' : 's') + '? This cannot be undone.')) { ev.preventDefault(); return; }
    bulkKeys.value = checked.map(function (c) { return c.value; }).join('\n');
  });

  // Confirm before deleting a single lead group.
  document.querySelectorAll('.lead-del-form').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      var who = f.getAttribute('data-name') || 'this lead';
      if (!window.confirm('Delete all submissions from "' + who + '"? This cannot be undone.')) ev.preventDefault();
    });
  });

  if (search) {
    // Highlight matching text within a lead's visible value cells.
    function markIn(it, q) {
      it.querySelectorAll('.l-email, .l-meta, .lt-kv .v').forEach(function (node) {
        var txt = node.getAttribute('data-orig');
        if (txt === null) { txt = node.textContent; node.setAttribute('data-orig', txt); }
        var idx = q ? txt.toLowerCase().indexOf(q) : -1;
        if (idx > -1) {
          node.textContent = '';
          node.appendChild(document.createTextNode(txt.slice(0, idx)));
          var mk = document.createElement('mark');
          mk.className = 'lead-hl';
          mk.textContent = txt.slice(idx, idx + q.length);
          node.appendChild(mk);
          node.appendChild(document.createTextNode(txt.slice(idx + q.length)));
        } else {
          node.textContent = txt;
        }
      });
    }

    function runSearch() {
      var q = (search.value || '').trim().toLowerCase();
      var shown = 0, first = null;
      items.forEach(function (it) {
        var vis = q === '' || it.getAttribute('data-search').indexOf(q) > -1;
        it.style.display = vis ? '' : 'none';
        it.classList.remove('match-blink');
        markIn(it, q === '' ? '' : q);
        if (vis && q !== '') {
          shown++;
          it.classList.add('open');            // expand so the matched detail is visible
          void it.offsetWidth;                  // restart the blink animation
          it.classList.add('match-blink');      // highlight + blink the matched lead
          if (!first) first = it;
        } else if (vis) {
          shown++;
          it.classList.remove('open');
        }
      });
      if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (noResults) noResults.style.display = (items.length && shown === 0) ? 'block' : 'none';
      updateBulk();
    }

    // Search ONLY on demand — click the icon or press Enter (no per-keystroke flicker).
    var searchBtn = document.getElementById('lead-search-btn');
    if (searchBtn) searchBtn.addEventListener('click', runSearch);
    search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); runSearch(); } });
  }
})();
</script>
<?php admin_foot(); ?>
