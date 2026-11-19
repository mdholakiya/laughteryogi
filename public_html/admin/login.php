<?php
require_once dirname(__DIR__, 2).'/app/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
    session_start();
}
if (!empty($_SESSION['admin'])) ly_redirect('dashboard.php');

$csrf = ly_csrf('admin_login_csrf');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Max 5 failed attempts per 15 minutes.
    $now = time();
    $attempts = array_values(array_filter($_SESSION['admin_login_attempts'] ?? [], fn($time) => $now - (int)$time < 900));
    // Same limit kept in the database too, so clearing cookies does not reset it.
    $emailKey = 'email:'.strtolower(trim((string)($_POST['email'] ?? '')));
    $limitKeys = ['ip:'.ly_client_ip() => 20, $emailKey => 5];

    if (count($attempts) >= 5 || ly_rate_limited('admin_login', $limitKeys, 900)) {
        $error = 'Too many login attempts. Please wait 15 minutes and try again.';
    } elseif (!ly_csrf_valid('admin_login_csrf', $_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh the page and try again.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $admin = $email ? ly_find_admin_login($email) : null;
        if ($admin && !empty($admin['password_hash']) && password_verify((string)($_POST['password'] ?? ''), (string)$admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = (int)$admin['id'];
            unset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_csrf']);
            ly_rate_clear('admin_login', [$emailKey]);
            ly_redirect('dashboard.php');
        }
        ly_rate_hit('admin_login', $limitKeys);
        $attempts[] = $now;
        $_SESSION['admin_login_attempts'] = $attempts;
        $error = 'Email or password is incorrect.';
    }
}

ly_render('admin/login', ['csrf' => $csrf, 'error' => $error], null);
