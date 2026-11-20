<?php

function ly_smtp_read($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $response;
}

function ly_smtp_command($socket, string $command, array $expected): bool {
    if ($command !== '') fwrite($socket, $command."\r\n");
    $response = ly_smtp_read($socket);
    $code = (int) substr($response, 0, 3);
    return in_array($code, $expected, true);
}

function ly_smtp_header(string $value): string {
    return '=?UTF-8?B?'.base64_encode(str_replace(array("\r", "\n"), '', $value)).'?=';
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
    $configFile = dirname(__DIR__).'/config/smtp.php';
    if (!is_file($configFile)) {
        error_log('Laughter Yogi SMTP: backend/config/smtp.php is missing.');
        return false;
    }
    $config = require $configFile;
    $host = trim((string) ($config['host'] ?? ''));
    $port = (int) ($config['port'] ?? 465);
    $encryption = strtolower((string) ($config['encryption'] ?? 'ssl'));
    $username = trim((string) ($config['username'] ?? ''));
    $password = (string) ($config['password'] ?? '');
    $fromName = trim((string) ($config['from_name'] ?? 'Laughter Yogi'));
    if (!$host || !$username || !$password || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

    $remote = ($encryption === 'ssl' ? 'ssl://' : '').$host.':'.$port;
    $errno = 0; $error = '';
    $context = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host)));
    $socket = @stream_socket_client($remote, $errno, $error, 20, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        error_log('Laughter Yogi SMTP connection failed: '.$errno.' '.$error);
        return false;
    }
    stream_set_timeout($socket, 20);

    $ok = ly_smtp_command($socket, '', array(220));
    $serverName = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['SERVER_NAME'] ?? 'laughteryogi.in')) ?: 'laughteryogi.in';
    $ok = $ok && ly_smtp_command($socket, 'EHLO '.$serverName, array(250));
    if ($ok && $encryption === 'tls') {
        $ok = ly_smtp_command($socket, 'STARTTLS', array(220));
        if ($ok) $ok = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($ok) $ok = ly_smtp_command($socket, 'EHLO '.$serverName, array(250));
    }
    $ok = $ok && ly_smtp_command($socket, 'AUTH LOGIN', array(334));
    $ok = $ok && ly_smtp_command($socket, base64_encode($username), array(334));
    $ok = $ok && ly_smtp_command($socket, base64_encode($password), array(235));
    $ok = $ok && ly_smtp_command($socket, 'MAIL FROM:<'.$username.'>', array(250));
    $ok = $ok && ly_smtp_command($socket, 'RCPT TO:<'.$to.'>', array(250, 251));
    $ok = $ok && ly_smtp_command($socket, 'DATA', array(354));

    if ($ok) {
        $safeReply = filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : $username;
        $messageId = '<'.bin2hex(random_bytes(12)).'@'.$serverName.'>';
        $headers = array(
            'Date: '.date(DATE_RFC2822),
            'Message-ID: '.$messageId,
            'From: '.ly_smtp_header($fromName).' <'.$username.'>',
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
        $response = ly_smtp_read($socket);
        $ok = in_array((int) substr($response, 0, 3), array(250), true);
    }
    @fwrite($socket, "QUIT\r\n");
    fclose($socket);
    if (!$ok) error_log('Laughter Yogi SMTP: server rejected the email transaction.');
    return $ok;
}
