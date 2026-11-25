<?php

function ly_smtp_read($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $response;
}

// Last reply from the mail server, kept for the error log.
function ly_smtp_last_reply(?string $reply = null): string {
    static $last = '';
    if ($reply !== null) $last = trim(preg_replace('/\s+/', ' ', $reply));
    return $last;
}

function ly_smtp_command($socket, string $command, array $expected): bool {
    if ($command !== '') fwrite($socket, $command."\r\n");
    $response = ly_smtp_read($socket);
    ly_smtp_last_reply($response === '' ? '(no reply / connection closed)' : $response);
    $code = (int) substr($response, 0, 3);
    return in_array($code, $expected, true);
}

function ly_smtp_header(string $value): string {
    return '=?UTF-8?B?'.base64_encode(str_replace(array("\r", "\n"), '', $value)).'?=';
}

// Writes why an email failed to the PHP error log (hPanel -> PHP error logs). Never logs the password.
function ly_smtp_log(string $step, string $to = ''): void {
    error_log('Laughter Yogi SMTP failed at '.$step.($to !== '' ? ' (to '.$to.')' : '').': '.ly_smtp_last_reply());
}

function ly_smtp_config(): ?array {
    static $config = null;
    if ($config !== null) return $config ?: null;
    $configFile = dirname(__DIR__).'/config/smtp.php';
    if (!is_file($configFile)) {
        error_log('Laughter Yogi SMTP: backend/config/smtp.php is missing.');
        $config = array();
        return null;
    }
    $raw = require $configFile;
    $config = array(
        'host' => trim((string) ($raw['host'] ?? '')),
        'port' => (int) ($raw['port'] ?? 465),
        'encryption' => strtolower((string) ($raw['encryption'] ?? 'ssl')),
        'username' => trim((string) ($raw['username'] ?? '')),
        'password' => (string) ($raw['password'] ?? ''),
        'from_name' => trim((string) ($raw['from_name'] ?? 'Laughter Yogi')),
    );
    if (!$config['host'] || !$config['username'] || !$config['password']) {
        error_log('Laughter Yogi SMTP: host, username or password is empty in .env.');
        $config = array();
        return null;
    }
    return $config;
}

// One logged-in connection to the mail server, reused for every email sent during this page load
// (opening a new connection for each email made Hostinger refuse the later ones, e.g. the OTP).
function ly_smtp_connection(bool $reset = false) {
    static $socket = null;
    static $closer = false;
    if ($reset) {
        if (is_resource($socket)) { @fwrite($socket, "QUIT\r\n"); @fclose($socket); }
        $socket = null;
        return null;
    }
    if (is_resource($socket) && !feof($socket)) return $socket;
    $socket = null;

    $config = ly_smtp_config();
    if (!$config) return null;
    $host = $config['host'];
    $remote = ($config['encryption'] === 'ssl' ? 'ssl://' : '').$host.':'.$config['port'];
    $errno = 0; $error = '';
    $context = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host)));
    $conn = @stream_socket_client($remote, $errno, $error, 20, STREAM_CLIENT_CONNECT, $context);
    if (!$conn) {
        error_log('Laughter Yogi SMTP connection failed: '.$errno.' '.$error);
        return null;
    }
    stream_set_timeout($conn, 20);

    $serverName = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['SERVER_NAME'] ?? 'laughteryogi.in')) ?: 'laughteryogi.in';
    $steps = array(
        array('greeting', '', array(220)),
        array('EHLO', 'EHLO '.$serverName, array(250)),
    );
    foreach ($steps as [$step, $command, $expected]) {
        if (!ly_smtp_command($conn, $command, $expected)) { ly_smtp_log($step); @fclose($conn); return null; }
    }
    if ($config['encryption'] === 'tls') {
        if (!ly_smtp_command($conn, 'STARTTLS', array(220)) || !@stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) || !ly_smtp_command($conn, 'EHLO '.$serverName, array(250))) {
            ly_smtp_log('STARTTLS'); @fclose($conn); return null;
        }
    }
    if (!ly_smtp_command($conn, 'AUTH LOGIN', array(334))
        || !ly_smtp_command($conn, base64_encode($config['username']), array(334))
        || !ly_smtp_command($conn, base64_encode($config['password']), array(235))) {
        ly_smtp_log('login (check SMTP_USERNAME / SMTP_PASSWORD)'); @fclose($conn); return null;
    }

    $socket = $conn;
    if (!$closer) { $closer = true; register_shutdown_function(function () { ly_smtp_connection(true); }); }
    return $socket;
}

// Sends one email on the shared connection. Returns false (and logs why) when the server refuses it.
function ly_smtp_deliver($socket, array $config, string $to, string $subject, string $html, string $replyTo): bool {
    if (!ly_smtp_command($socket, 'MAIL FROM:<'.$config['username'].'>', array(250))) { ly_smtp_log('MAIL FROM', $to); return false; }
    if (!ly_smtp_command($socket, 'RCPT TO:<'.$to.'>', array(250, 251))) { ly_smtp_log('RCPT TO', $to); @ly_smtp_command($socket, 'RSET', array(250)); return false; }
    if (!ly_smtp_command($socket, 'DATA', array(354))) { ly_smtp_log('DATA', $to); @ly_smtp_command($socket, 'RSET', array(250)); return false; }

    $serverName = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['SERVER_NAME'] ?? 'laughteryogi.in')) ?: 'laughteryogi.in';
    $safeReply = filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : $config['username'];
    $headers = array(
        'Date: '.date(DATE_RFC2822),
        'Message-ID: <'.bin2hex(random_bytes(12)).'@'.$serverName.'>',
        'From: '.ly_smtp_header($config['from_name']).' <'.$config['username'].'>',
        'Reply-To: '.$safeReply,
        'To: <'.$to.'>',
        'Subject: '.ly_smtp_header($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64'
    );
    $body = chunk_split(base64_encode($html), 76, "\r\n");
    $data = implode("\r\n", $headers)."\r\n\r\n".$body;
    $data = preg_replace('/(?m)^\./', '..', $data);
    fwrite($socket, $data."\r\n.\r\n");
    if (!ly_smtp_command($socket, '', array(250))) { ly_smtp_log('sending message', $to); return false; }
    return true;
}

function ly_smtp_send(string $to, string $subject, string $html, string $replyTo): bool {
    // Local testing: MAIL_MODE=log writes emails to storage/mail.log instead of sending them.
    if (ly_env('MAIL_MODE') === 'log') {
        $dir = dirname(__DIR__, 2).'/storage';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '</p>'], "\n", $html))));
        file_put_contents($dir.'/mail.log', '['.date('Y-m-d H:i:s')."] To: $to | Subject: $subject\n$text\n\n", FILE_APPEND);
        return true;
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $config = ly_smtp_config();
    if (!$config) return false;

    // Try on the shared connection; if it has dropped, reconnect once and try again.
    for ($try = 1; $try <= 2; $try++) {
        $socket = ly_smtp_connection();
        if (!$socket) return false;
        if (ly_smtp_deliver($socket, $config, $to, $subject, $html, $replyTo)) return true;
        if (is_resource($socket) && !feof($socket) && strpos(ly_smtp_last_reply(), '(no reply') === false) return false; // server refused this email: retrying will not help
        ly_smtp_connection(true);
    }
    return false;
}
