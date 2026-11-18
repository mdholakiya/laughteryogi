<?php
require_once dirname(__DIR__, 2).'/app/bootstrap.php';
ly_session_start();

if (!empty($_SESSION['student'])) {
    ly_redirect_to_checkout_if_pending(ly_student_checkout_return());
    ly_redirect('dashboard.php');
}

$csrf = ly_csrf('register_csrf');
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = filter_var(strtolower(trim((string)($_POST['email'] ?? ''))), FILTER_VALIDATE_EMAIL);
    $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!ly_csrf_valid('register_csrf', $_POST['csrf_token'] ?? '')) $message = 'Security check failed. Refresh and try again.';
    elseif (trim((string)($_POST['website_url'] ?? '')) !== '') $message = 'Account could not be created.'; // honeypot
    elseif (!empty($_SESSION['registration_completed_at']) && time() - (int)$_SESSION['registration_completed_at'] < 3600) $message = 'An account was recently created. Please use the login page.';
    elseif (strlen($name) < 2 || strlen($name) > 120 || !$email || strlen((string)$email) > 190) $message = 'Please enter a valid name and email address.';
    elseif (strlen($phone) < 7 || strlen($phone) > 15) $message = 'Please enter a valid phone number.';
    elseif (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) $message = 'Password must be 8–72 characters and include a letter and number.';
    elseif (ly_email_taken($email)) $message = 'This email is already registered. Please log in or reset your password.';
    elseif (!($uid = ly_create_student($name, $email, $phone, $password))) $message = 'Account could not be created. Please try again.';
    else {
        $_SESSION['registration_completed_at'] = time();
        unset($_SESSION['student'], $_SESSION['register_csrf']);
        ly_send_registration_emails(ly_db(), $uid, $name, $email, $phone);
        if (ly_first_login_otp_send($uid, $name, $email)) ly_redirect('verify-login-otp.php');
        $message = 'Account created, but OTP email could not be sent. Use login to request it again.';
    }
}

ly_render('student/register', ['pageTitle' => 'Create Account', 'csrf' => $csrf, 'message' => $message], 'auth');
