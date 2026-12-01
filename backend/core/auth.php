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

// One password rule for register, reset and profile. Returns an error message or ''.
function ly_password_error(string $password): string {
    if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must be 8–72 characters and include a letter and a number.';
    }
    return '';
}

// Phone as 10 digits ("+91 98765 43210" or "098765 43210" -> "9876543210"), or '' when invalid.
function ly_clean_phone(string $phone): string {
    if (preg_match('/[^\d\s+().-]/', $phone)) return ''; // letters or other symbols
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) === 12 && strncmp($digits, '91', 2) === 0) $digits = substr($digits, 2);
    elseif (strlen($digits) === 11 && $digits[0] === '0') $digits = substr($digits, 1);
    return strlen($digits) === 10 ? $digits : '';
}
const LY_PHONE_ERROR = 'Please enter a valid phone number (10 digits).';

// A person's name: letters (any language), spaces, dot, apostrophe and hyphen; 2–120 characters.
function ly_valid_name(string $name): bool {
    return (bool) preg_match("/^\p{L}[\p{L}\p{M} .'-]{1,119}$/u", $name);
}
const LY_NAME_ERROR = 'Please enter a valid name (letters only).';

function ly_student_id(): int {
    return (int)($_SESSION['student'] ?? 0);
}

// Use at the top of every logged-in student page.
function ly_require_student(): int {
    ly_session_start();
    if (empty($_SESSION['student'])) ly_redirect('login');
    // After a password change (or reset) every other logged-in device is signed out.
    $sig = ly_student_password_sig(ly_student_id());
    if (!isset($_SESSION['student_pw'])) $_SESSION['student_pw'] = $sig; // sessions from before this check
    if ($sig === '' || !hash_equals((string)$_SESSION['student_pw'], $sig)) {
        unset($_SESSION['student'], $_SESSION['student_pw']);
        ly_redirect('login?signed_out=1');
    }
    return ly_student_id();
}

// Short fingerprint of the student's current password hash ('' if the account no longer exists).
function ly_student_password_sig(int $userId): string {
    $hash = function_exists('ly_student_password_hash') ? ly_student_password_hash($userId) : null;
    return $hash === null ? '' : substr(hash('sha256', $hash), 0, 20);
}

function ly_student_sign_in(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['student'] = $userId;
    $_SESSION['student_pw'] = ly_student_password_sig($userId);
    if (function_exists('ly_mark_last_login')) ly_mark_last_login($userId);
}

// A visitor who started checkout before logging in is sent back to payment afterwards.
function ly_student_checkout_return(): string {
    return (string)($_SESSION['student_checkout_return'] ?? '');
}

function ly_redirect_to_checkout_if_pending(string $checkoutReturn): void {
    if (strpos($checkoutReturn, 'payment') !== 0) return;
    unset($_SESSION['student_checkout_return']);
    ly_redirect('../'.$checkoutReturn);
}

// ---- Admin ----

function ly_require_admin(): void {
    ly_session_start();
    if (empty($_SESSION['admin'])) ly_redirect('login');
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
