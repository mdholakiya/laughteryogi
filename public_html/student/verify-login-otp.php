<?php
// Second step of a student's first login: confirm the 6-digit code sent by email.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
ly_email_bootstrap(ly_db());
header('Cache-Control:no-store');

$pending = $_SESSION['first_login_otp'] ?? null;
if (!is_array($pending) || empty($pending['user_id'])) ly_redirect('login');

// "Wrong email? Start again": forget this OTP; the checkout return (if any) is kept.
if (isset($_GET['restart']) && ly_csrf_valid('login_otp_csrf', (string)($_GET['t'] ?? ''))) {
    if (!empty($pending['checkout_return'])) $_SESSION['student_checkout_return'] = (string)$pending['checkout_return'];
    unset($_SESSION['first_login_otp'], $_SESSION['registration_completed_at']);
    ly_redirect('register'.(!empty($_SESSION['student_checkout_return']) ? '?checkout=1' : ''));
}

$csrf = ly_csrf('login_otp_csrf');
$message = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('login_otp_csrf', $_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Refresh and try again.';
    } elseif (isset($_POST['resend'])) {
        $wait = 60 - (time() - (int)($pending['sent_at'] ?? 0));
        if ($wait > 0) $message = 'Please wait '.$wait.' seconds before requesting another OTP.';
        elseif (ly_first_login_otp_send((int)$pending['user_id'], (string)$pending['name'], (string)$pending['email'])) {
            $success = 'A new OTP has been sent.';
            $pending = $_SESSION['first_login_otp'];
        } else $message = ly_first_login_otp_error() ?: 'OTP email could not be sent.';
    } else {
        $otp = preg_replace('/\D/', '', (string)($_POST['otp'] ?? ''));
        $attempts = (int)($pending['attempts'] ?? 0);
        $uid = (int)$pending['user_id'];
        $email = (string)$pending['email'];
        $name = (string)$pending['name'];

        $wrongKey = ['user:'.$uid => LY_LOGIN_OTP_MAX_WRONG];
        if (time() > (int)($pending['expires_at'] ?? 0)) $message = 'OTP expired. Request a new OTP.';
        elseif ($attempts >= 5) $message = 'Too many incorrect attempts. Request a new OTP.';
        elseif (ly_rate_limited('login_otp_wrong', $wrongKey, 3600)) $message = 'Too many incorrect attempts for this account. Please try again after 1 hour.';
        elseif (strlen($otp) !== 6 || !hash_equals((string)$pending['code_hash'], hash('sha256', $otp))) {
            $_SESSION['first_login_otp']['attempts'] = $attempts + 1;
            ly_rate_hit('login_otp_wrong', $wrongKey);
            $message = 'Incorrect OTP. Please try again.';
        } elseif (!ly_student_exists($uid, $email)) {
            $message = 'Student account could not be verified.';
        } else {
            $checkoutReturn = (string)($pending['checkout_return'] ?? ly_student_checkout_return());
            ly_mark_first_login($uid);
            unset($_SESSION['first_login_otp'], $_SESSION['login_otp_csrf']);
            ly_student_sign_in($uid);
            ly_send_first_login_email(ly_db(), $uid, $name, $email);
            if (strpos($checkoutReturn, 'payment') === 0) {
                $_SESSION['student_checkout_return'] = $checkoutReturn;
                ly_claim_verified_payment(ly_db(), $uid);
                ly_redirect('../'.$checkoutReturn);
            }
            $claimed = ly_claim_verified_payment(ly_db(), $uid);
            ly_redirect('dashboard'.($claimed ? '?purchase=success' : '?otp=verified'));
        }
    }
}

ly_render('student/verify-login-otp', [
    'pageTitle' => 'Verify Login OTP',
    'csrf' => $csrf,
    'message' => $message,
    'success' => $success,
    'masked' => ly_first_login_otp_masked_email(),
], 'auth');
