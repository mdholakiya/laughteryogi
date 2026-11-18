<?php
// Form tokens (CSRF) and student sign-in helpers.

// Per-form token stored in the session under $key, created on first use.
function ly_csrf(string $key): string {
    ly_session_start();
    if (empty($_SESSION[$key])) $_SESSION[$key] = bin2hex(random_bytes(32));
    return (string) $_SESSION[$key];
}

function ly_csrf_valid(string $key, $token): bool {
    return !empty($_SESSION[$key]) && hash_equals((string) $_SESSION[$key], (string) $token);
}

function ly_student_id(): int {
    return (int)($_SESSION['student'] ?? 0);
}

// Use at the top of every logged-in student page.
function ly_require_student(): int {
    ly_session_start();
    if (empty($_SESSION['student'])) ly_redirect('login.php');
    return ly_student_id();
}

function ly_student_sign_in(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['student'] = $userId;
}

// A visitor who started checkout before logging in is sent back to payment afterwards.
function ly_student_checkout_return(): string {
    return (string)($_SESSION['student_checkout_return'] ?? '');
}

function ly_redirect_to_checkout_if_pending(string $checkoutReturn): void {
    if (strpos($checkoutReturn, 'payment.php') !== 0) return;
    unset($_SESSION['student_checkout_return']);
    ly_redirect('../'.$checkoutReturn);
}

// ---- Admin ----

function ly_require_admin(): void {
    ly_session_start();
    if (empty($_SESSION['admin'])) ly_redirect('login.php');
}

function ly_admin_csrf(): string {
    return ly_csrf('admin_csrf');
}

// For admin actions (deletes) that only accept a POST carrying the admin token.
function ly_require_admin_post(string $suffix = ''): void {
    ly_require_admin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'.$suffix); }
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Security check failed'.$suffix); }
}
