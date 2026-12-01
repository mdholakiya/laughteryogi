<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();

if (!empty($_SESSION['student'])) {
    ly_redirect_to_checkout_if_pending(ly_student_checkout_return());
    ly_redirect('dashboard');
}

$csrf = ly_csrf('register_csrf');
$message = '';
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = filter_var(strtolower(trim((string)($_POST['email'] ?? ''))), FILTER_VALIDATE_EMAIL);
    $phone = ly_clean_phone((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $old = ['full_name' => $name, 'email' => trim((string)($_POST['email'] ?? '')), 'phone' => trim((string)($_POST['phone'] ?? ''))];

    if (!ly_csrf_valid('register_csrf', $_POST['csrf_token'] ?? '')) $message = 'Security check failed. Refresh and try again.';
    elseif (trim((string)($_POST['website_url'] ?? '')) !== '') $message = 'Account could not be created.'; // honeypot
    elseif (!empty($_SESSION['registration_completed_at']) && time() - (int)$_SESSION['registration_completed_at'] < 3600) $message = 'An account was recently created. Please use the login page.';
    elseif (ly_rate_limited('register', ['ip:'.ly_client_ip() => 5], 3600)) $message = 'Too many accounts were created from this network. Please try again after 1 hour.';
    elseif (!ly_valid_name($name)) $message = LY_NAME_ERROR;
    elseif (!$email || strlen((string)$email) > 190) $message = 'Please enter a valid email address.';
    elseif ($phone === '') $message = LY_PHONE_ERROR;
    elseif ($passwordError = ly_password_error($password)) $message = $passwordError;
    elseif (ly_email_taken($email)) $message = 'This email is already registered. Please log in or reset your password.';
    elseif (!($uid = ly_create_student($name, $email, $phone, $password))) $message = 'Account could not be created. Please try again.';
    else {
        $_SESSION['registration_completed_at'] = time();
        ly_rate_hit('register', ['ip:'.ly_client_ip() => 5]);
        unset($_SESSION['student'], $_SESSION['register_csrf']);
        // OTP first (the student needs it right now), then the welcome + admin emails.
        $otpSent = ly_first_login_otp_send($uid, $name, $email);
        ly_send_registration_emails(ly_db(), $uid, $name, $email, $phone);
        if ($otpSent) ly_redirect('verify-login-otp');
        $message = 'Account created, but '.lcfirst(ly_first_login_otp_error() ?: 'OTP email could not be sent.').' Use login to request it again.';
    }
}

ly_render('student/register', ['pageTitle' => 'Create Account', 'csrf' => $csrf, 'message' => $message, 'old' => $old, 'checkoutPending' => !empty($_SESSION['student_checkout_return'])], 'auth');
