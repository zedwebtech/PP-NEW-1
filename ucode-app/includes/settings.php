<?php
require_once __DIR__ . '/../config/db.php';

function all_settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (get_db()->query('SELECT key, value FROM settings') as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $s = all_settings();
    return array_key_exists($key, $s) ? (string)$s[$key] : $default;
}

function save_setting(string $key, string $value): void
{
    $db = get_db();
    $st = $db->prepare('INSERT INTO settings (key, value) VALUES (:k, :v)
                        ON CONFLICT(key) DO UPDATE SET value = :v');
    $st->execute([':k' => $key, ':v' => $value]);
}

// Canonical defaults for the customer-facing message settings.
function message_defaults(): array
{
    return [
        'error_message'   => 'There was an issue with U Code. Try again in a little while.',
        'welcome_message' => "Hi there! \u{1F44B} Welcome to U Code support. Please share a few details below and we'll connect you with an agent.",
        'chat_message'    => "Thanks for reaching out! One of our agents will be connecting with you in just a few moments. In the meantime, feel free to type anything else on your mind right here — we typically reply within a few minutes.",
        'call_message'    => 'Prefer to talk now? Please call us and an agent will assist you right away.',
    ];
}

// Wrap words listed in the red/blue CSV lists with highlight spans (rest stays plain).
// Single-pass so an injected class/word can never corrupt the markup.
function highlight_words(string $text, string $redCsv, string $blueCsv): string
{
    $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $map = [];
    foreach (array_filter(array_map('trim', explode(',', $redCsv))) as $w) { $map[mb_strtolower($w)] = 'hl-red'; }
    foreach (array_filter(array_map('trim', explode(',', $blueCsv))) as $w) { $map[mb_strtolower($w)] = 'hl-blue'; }
    if (!$map) return $safe;
    $words = array_keys($map);
    usort($words, fn($a, $b) => mb_strlen($b) - mb_strlen($a));
    $alt = implode('|', array_map(fn($w) => preg_quote(htmlspecialchars($w, ENT_QUOTES, 'UTF-8'), '/'), $words));
    return preg_replace_callback('/(?<![\p{L}\p{N}])(' . $alt . ')(?![\p{L}\p{N}])/iu', function ($m) use ($map) {
        $cls = $map[mb_strtolower($m[0])] ?? '';
        return $cls ? '<span class="' . $cls . '">' . $m[0] . '</span>' : $m[0];
    }, $safe);
}

// Stored value if set, otherwise the canonical default (so fields/messages are never blank).
function setting_or_default(string $key): string
{
    $v = setting($key);
    if ($v !== '') return $v;
    $d = message_defaults();
    return $d[$key] ?? '';
}
