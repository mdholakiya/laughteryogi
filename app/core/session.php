<?php
// Session start and the token that protects public forms (contact, newsletter).

function ly_session_start(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

function ly_public_form_token(): string {
    ly_session_start();
    if (empty($_SESSION['public_form_token'])) {
        $_SESSION['public_form_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['public_form_token'];
}
