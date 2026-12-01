<?php
// Password reset in two steps: email a 6-digit code, then set a new password.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
header('Cache-Control:no-store');

$csrf = ly_csrf('reset_csrf');
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('reset_csrf', $_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Refresh and try again.';
    } elseif (isset($_POST['change_email'])) {
        // "Use a different email": back to step 1.
        unset($_SESSION['password_reset']);
    } elseif (isset($_POST['send_otp']) || isset($_POST['resend_otp'])) {
        // Resend uses the email of the OTP already in progress.
        if (isset($_POST['resend_otp'])) $_POST['email'] = (string)($_SESSION['password_reset']['email'] ?? $_SESSION['reset_last_email'] ?? '');
        $now = time();
        $wait = 60 - ($now - (int)($_SESSION['reset_sent_at'] ?? 0));
        // Also limited in the database (per email and per IP), so new sessions cannot flood a mailbox.
        $limitKeys = ['ip:'.ly_client_ip() => 10, 'email:'.strtolower(trim((string)($_POST['email'] ?? ''))) => 3];
        if ($wait > 0) {
            $message = 'Please wait '.$wait.' seconds before requesting another OTP.';
        } elseif (ly_rate_limited('reset_send', $limitKeys, 3600)) {
            $message = 'Too many OTP requests. Please try again after some time.';
        } else {
            $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
            $_SESSION['reset_sent_at'] = $now;
            if ($email) $_SESSION['reset_last_email'] = $email;
            ly_rate_hit('reset_send', $limitKeys);
            if ($email && ly_student_email_registered($email)) {
                $otp = (string) random_int(100000, 999999);
                $_SESSION['password_reset'] = ['email' => $email, 'hash' => password_hash($otp, PASSWORD_DEFAULT), 'expires' => $now + 600, 'attempts' => 0];
                $html = ly_email_template('Reset your password', 'Use this secure one-time code to reset your password.', '<p style="font-size:32px;font-weight:700;letter-spacing:8px;text-align:center">'.htmlspecialchars($otp).'</p><p>This code expires in 10 minutes.</p>');
                if (!ly_send_email($email, 'Your Laughter Yogi password reset code', $html)) unset($_SESSION['password_reset']);
            }
            // Same answer whether or not the email exists, so accounts cannot be probed.
            $message = isset($_POST['resend_otp']) ? 'A new OTP has been sent. Please use the latest code.' : 'If this email is registered, an OTP has been sent.';
            $success = true;
        }
    } elseif (isset($_POST['reset_password'])) {
        $pending = $_SESSION['password_reset'] ?? null;
        $otp = preg_replace('/\D/', '', (string)($_POST['otp'] ?? ''));
        $password = (string)($_POST['new_password'] ?? '');

        if (!is_array($pending) || time() > (int)($pending['expires'] ?? 0)) $message = 'OTP expired. Please request a new one.';
        elseif ((int)($pending['attempts'] ?? 0) >= 5) $message = 'Too many incorrect attempts. Request a new OTP.';
        elseif ($passwordError = ly_password_error($password)) $message = $passwordError;
        elseif (strlen($otp) !== 6 || !password_verify($otp, (string)$pending['hash'])) {
            $_SESSION['password_reset']['attempts'] = (int)$pending['attempts'] + 1;
            $message = 'Invalid OTP. Please try again.';
        } elseif (ly_set_student_password_by_email($pending['email'], $password)) {
            $done = ly_email_template('Password changed successfully', 'Your Laughter Yogi password has been updated.', '<p>If you did not make this change, please contact us immediately.</p>', 'Student login', 'https://laughteryogi.in/student/login');
            ly_send_email($pending['email'], 'Your password was changed - Laughter Yogi', $done);
            unset($_SESSION['password_reset'], $_SESSION['reset_csrf'], $_SESSION['reset_sent_at'], $_SESSION['reset_last_email']);
            session_regenerate_id(true);
            ly_redirect('login?reset=success');
        } else {
            $message = 'Password could not be changed.';
        }
    }
}

$showReset = !empty($_SESSION['password_reset']) && time() < ((int)$_SESSION['password_reset']['expires']);
// Masked email for "We sent a code to ab****@gmail.com".
$resetEmail = (string)($_SESSION['password_reset']['email'] ?? '');
$maskedEmail = '';
if ($resetEmail !== '' && strpos($resetEmail, '@') !== false) {
    [$local, $domain] = explode('@', $resetEmail, 2);
    $maskedEmail = substr($local, 0, min(2, strlen($local))).'****@'.$domain;
}
$resendWait = max(0, 60 - (time() - (int)($_SESSION['reset_sent_at'] ?? 0)));
ly_render('student/forgot-password', ['pageTitle' => 'Forgot Password', 'csrf' => $csrf, 'message' => $message, 'success' => $success, 'showReset' => $showReset, 'maskedEmail' => $maskedEmail, 'resendWait' => $resendWait], 'auth');
