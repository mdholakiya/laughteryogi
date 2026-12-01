<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
ly_email_bootstrap(ly_db());

if (!empty($_SESSION['student'])) {
    ly_redirect_to_checkout_if_pending(ly_student_checkout_return());
    ly_redirect('dashboard');
}
if (($_GET['checkout'] ?? '') === '1' && !empty($_SESSION['student_checkout_return'])) ly_redirect('register?checkout=1');

$csrf = ly_csrf('student_login_csrf');
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Max 5 failed attempts per 5 minutes.
    $now = time();
    $attempts = array_values(array_filter($_SESSION['student_login_attempts'] ?? [], fn($t) => $now - (int)$t < 300));
    // Same limit kept in the database too, so clearing cookies does not reset it.
    $emailKey = 'email:'.strtolower(trim((string)($_POST['email'] ?? '')));
    $limitKeys = ['ip:'.ly_client_ip() => 20, $emailKey => 5];

    if (count($attempts) >= 5 || ly_rate_limited('student_login', $limitKeys, 300)) {
        $message = 'Too many login attempts. Please wait 5 minutes.';
    } elseif (!ly_csrf_valid('student_login_csrf', $_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Refresh and try again.';
    } else {
        $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string)($_POST['password'] ?? '');
        $student = $email ? ly_find_student_login($email) : null;

        if ($student && password_verify($password, (string)$student['password_hash'])) {
            unset($_SESSION['student_login_attempts']);
            ly_rate_clear('student_login', [$emailKey]);
            if (empty($student['first_login_at'])) {
                // First login must be confirmed with an emailed OTP.
                unset($_SESSION['student']);
                if (ly_first_login_otp_send((int)$student['id'], (string)$student['full_name'], (string)$student['email'])) ly_redirect('verify-login-otp');
                $message = 'Password is correct, but '.lcfirst(ly_first_login_otp_error() ?: 'OTP email could not be sent.');
            } else {
                $checkoutReturn = ly_student_checkout_return();
                ly_student_sign_in((int)$student['id']);
                unset($_SESSION['student_login_csrf']);
                $claimed = ly_claim_verified_payment(ly_db(), (int)$student['id']);
                ly_redirect_to_checkout_if_pending($checkoutReturn);
                ly_redirect('dashboard'.($claimed ? '?purchase=success' : ''));
            }
        } else {
            ly_rate_hit('student_login', $limitKeys);
            $attempts[] = $now;
            $_SESSION['student_login_attempts'] = $attempts;
            $message = 'Email or password is incorrect.';
        }
    }
}

ly_render('student/login', [
    'pageTitle' => 'Student Login',
    'csrf' => $csrf,
    'message' => $message,
    'oldEmail' => trim((string)($_POST['email'] ?? '')),
    'checkoutPending' => !empty($_SESSION['student_checkout_return']),
    'paymentVerified' => ($_GET['payment'] ?? '') === 'success',
], 'auth');
