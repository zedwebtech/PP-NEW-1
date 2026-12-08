<?php
// Chat auto-distribution among agents.
// Cap modes:
//   concurrent = max OPEN chats at once (frees when a chat closes)
//   daily      = max chats assigned per calendar day (UTC), resets each day
// Presence routing (when enabled) skips agents who are away/offline.
require_once __DIR__ . '/settings.php';

// Online = agent marked "online" AND seen (heartbeat) within the window.
function agent_is_online(array $a, int $window = 300): bool
{
    if (($a['presence'] ?? 'online') !== 'online') return false;
    $ls = $a['last_seen'] ?? '';
    if ($ls === '') return false;
    $t = strtotime($ls);
    return $t && (time() - $t) <= $window;
}

// Current load for an agent, respecting the configured cap mode.
function agent_load(PDO $db, int $agentId): int
{
    if (setting('cap_mode', 'concurrent') === 'daily') {
        $today = gmdate('Y-m-d');
        $st = $db->prepare("SELECT COUNT(*) FROM conversations WHERE assigned_agent_id = :a AND substr(created_at,1,10) = :d");
        $st->execute([':a' => $agentId, ':d' => $today]);
        return (int)$st->fetchColumn();
    }
    $st = $db->prepare("SELECT COUNT(*) FROM conversations WHERE assigned_agent_id = :a AND status = 'open'");
    $st->execute([':a' => $agentId]);
    return (int)$st->fetchColumn();
}

// All agents (optionally only active) with open_load + online flag attached.
function agents_with_load(PDO $db, bool $activeOnly = true): array
{
    $sql = "SELECT * FROM agents";
    if ($activeOnly) $sql .= " WHERE active = 1";
    $sql .= " ORDER BY id ASC";
    $rows = $db->query($sql)->fetchAll();
    foreach ($rows as &$a) {
        $a['open_load'] = agent_load($db, (int)$a['id']);
        $a['online'] = agent_is_online($a);
    }
    unset($a);
    return $rows;
}

// Active agents with spare capacity (and online, if presence routing is on).
function eligible_agents(PDO $db): array
{
    $presenceOn = setting('presence_routing', '1') === '1';
    $out = [];
    foreach (agents_with_load($db, true) as $a) {
        if ($presenceOn && !$a['online']) continue;
        $cap = (int)$a['max_chats'];
        if ($cap <= 0) $cap = PHP_INT_MAX; // 0 = unlimited
        if ((int)$a['open_load'] < $cap) $out[] = $a;
    }
    return $out;
}

// Route a conversation to an agent using the configured distribution method.
// Returns the agent id chosen, or 0 if none eligible (left unassigned).
function assign_conversation(PDO $db, int $cid): int
{
    $eligible = eligible_agents($db);
    if (!$eligible) return 0; // all capped/offline — stays unassigned, still visible in admin

    $method = setting('chat_distribution', 'round_robin');
    $chosen = null;

    if ($method === 'random') {
        $chosen = $eligible[random_int(0, count($eligible) - 1)];
    } elseif ($method === 'least_loaded') {
        usort($eligible, fn($x, $y) => ((int)$x['open_load'] <=> (int)$y['open_load']) ?: ((int)$x['id'] <=> (int)$y['id']));
        $chosen = $eligible[0];
    } else { // round_robin (alternate one-by-one)
        $ptr = (int)setting('rr_pointer', '0');
        foreach ($eligible as $a) { if ((int)$a['id'] > $ptr) { $chosen = $a; break; } }
        if (!$chosen) $chosen = $eligible[0]; // wrap around
    }

    $aid = (int)$chosen['id'];
    $db->prepare("UPDATE conversations SET assigned_agent_id = :a WHERE id = :c")
       ->execute([':a' => $aid, ':c' => $cid]);
    if ($method === 'round_robin') save_setting('rr_pointer', (string)$aid);
    return $aid;
}

// Heartbeat: mark an agent as recently active (called from the portal).
function agent_touch(PDO $db, int $id): void
{
    $db->prepare("UPDATE agents SET last_seen = :t WHERE id = :i")->execute([':t' => gmdate('c'), ':i' => $id]);
}
