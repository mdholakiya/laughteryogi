<?php
// Session start and the token that protects public forms (contact, newsletter).

function ly_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    // Cookie cannot be read by JavaScript, is not sent from other sites' forms, and is HTTPS-only on the live site.
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    if (!headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['path' => '/', 'httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
    }
    session_start();
}

function ly_public_form_token(): string {
    ly_session_start();
    if (empty($_SESSION['public_form_token'])) {
        $_SESSION['public_form_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['public_form_token'];
}
