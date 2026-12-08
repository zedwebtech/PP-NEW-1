<?php
// Minimal native SMTP client (STARTTLS/SSL + AUTH LOGIN). No external dependencies.
require_once __DIR__ . '/settings.php';

function smtp_config_from_settings(): array
{
    return [
        'enabled'    => setting('smtp_enabled') === '1',
        'host'       => setting('smtp_host'),
        'port'       => (int)setting('smtp_port', '587'),
        'username'   => setting('smtp_username'),
        'password'   => setting('smtp_password'),
        'encryption' => setting('smtp_encryption', 'tls'),
        'strict_tls' => setting('smtp_strict_tls', '1') === '1',
        'from_email' => setting('smtp_from_email'),
        'from_name'  => setting('smtp_from_name'),
        'reply_to'   => setting('smtp_reply_to'),
    ];
}

function smtp_get_line($fp): string
{
    $data = '';
    while (($line = fgets($fp, 515)) !== false) {
        $data .= $line;
        // A completed response has a space as the 4th char (e.g. "250 OK").
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $data;
}

function smtp_cmd($fp, string $cmd, $expect, ?string &$err): bool
{
    if ($cmd !== '') fwrite($fp, $cmd . "\r\n");
    $resp = smtp_get_line($fp);
    $code = substr($resp, 0, 3);
    if (!in_array($code, (array)$expect, true)) {
        $err = 'SMTP: ' . trim($resp);
        return false;
    }
    return true;
}

function smtp_send(array $cfg, string $to, string $subject, string $htmlBody, ?string &$error = null, array $extraHeaders = []): bool
{
    $host = $cfg['host'];
    $port = (int)$cfg['port'];
    $enc  = $cfg['encryption'] ?? 'tls';
    $fromEmail = $cfg['from_email'] ?: $cfg['username'];
    $user = $cfg['username'] ?: $fromEmail;
    $pass = preg_replace('/\s+/', '', (string)$cfg['password']); // Gmail app passwords may be pasted with spaces
    $fromName  = $cfg['from_name'] ?? '';
    $replyTo   = $cfg['reply_to'] ?? '';
    $strict    = !empty($cfg['strict_tls']);
    $timeout   = 6; // short connect timeout so a blocked port (common on shared hosts) can't stall the visitor's submit

    if ($host === '' || $user === '' || $pass === '') {
        $error = 'SMTP host, username and password are required.';
        return false;
    }

    $ctx = stream_context_create(['ssl' => [
        'verify_peer' => $strict, 'verify_peer_name' => $strict, 'allow_self_signed' => !$strict,
    ]]);
    $scheme = ($enc === 'ssl') ? 'ssl://' : 'tcp://';
    $fp = @stream_socket_client($scheme . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { $error = "Connection failed: $errstr ($errno)"; return false; }
    stream_set_timeout($fp, $timeout);

    $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
    if (!smtp_cmd($fp, '', '220', $error)) { fclose($fp); return false; }
    if (!smtp_cmd($fp, $ehlo, '250', $error)) { fclose($fp); return false; }

    if ($enc === 'tls') {
        if (!smtp_cmd($fp, 'STARTTLS', '220', $error)) { fclose($fp); return false; }
        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
        }
        if (!@stream_socket_enable_crypto($fp, true, $crypto)) { $error = 'TLS negotiation failed.'; fclose($fp); return false; }
        if (!smtp_cmd($fp, $ehlo, '250', $error)) { fclose($fp); return false; }
    }

    if (!smtp_cmd($fp, 'AUTH LOGIN', '334', $error)) { fclose($fp); return false; }
    if (!smtp_cmd($fp, base64_encode($user), '334', $error)) { fclose($fp); return false; }
    if (!smtp_cmd($fp, base64_encode($pass), '235', $error)) {
        if ($error !== null && preg_match('/535|BadCredentials|Username and Password not accepted|5\.7\.8/i', $error)) {
            $error = 'Gmail rejected the login (535 Bad Credentials). Use your FULL Gmail address as the Username and a 16-character App Password (create one at myaccount.google.com/apppasswords with 2-Step Verification ON) — not your normal Google password.';
        }
        fclose($fp); return false;
    }

    if (!smtp_cmd($fp, 'MAIL FROM:<' . $fromEmail . '>', '250', $error)) { fclose($fp); return false; }
    if (!smtp_cmd($fp, 'RCPT TO:<' . $to . '>', ['250', '251'], $error)) { fclose($fp); return false; }
    if (!smtp_cmd($fp, 'DATA', '354', $error)) { fclose($fp); return false; }

    $fromHeader = $fromName !== '' ? '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>' : $fromEmail;
    $headers = [
        'From: ' . $fromHeader,
        'To: ' . $to,
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Date: ' . date('r'),
    ];
    if ($replyTo !== '') $headers[] = 'Reply-To: ' . $replyTo;
    foreach ($extraHeaders as $h) {
        if (is_string($h) && trim($h) !== '') $headers[] = trim($h);
    }

    $data = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody;
    // Dot-stuffing: escape lines that start with a dot.
    $data = preg_replace('/^\./m', '..', $data);
    fwrite($fp, $data . "\r\n.\r\n");
    if (!smtp_cmd($fp, '', '250', $error)) { fclose($fp); return false; }

    smtp_cmd($fp, 'QUIT', ['221', '250'], $error);
    fclose($fp);
    $error = null;
    return true;
}
