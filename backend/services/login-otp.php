<?php
require_once __DIR__.'/email.php';

// Why the last OTP could not be sent (shown to the student), or '' if it was sent.
function ly_first_login_otp_error(?string $set = null): string {
    static $error = '';
    if ($set !== null) $error = $set;
    return $error;
}

// Max OTP emails per student per hour, and max wrong OTP entries per student per hour (across all browsers).
const LY_LOGIN_OTP_MAX_SENDS = 6;
const LY_LOGIN_OTP_MAX_WRONG = 10;

function ly_first_login_otp_send(int $userId, string $name, string $email): bool {
    ly_first_login_otp_error('');
    if ($userId < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { ly_first_login_otp_error('OTP email could not be sent.'); return false; }
    $previous = $_SESSION['first_login_otp'] ?? null;
    $samePending = is_array($previous) && (int)($previous['user_id'] ?? 0) === $userId && time() < (int)($previous['expires_at'] ?? 0);
    // Logging in again within 60 seconds keeps the OTP that was just sent (no new email).
    if ($samePending && time() - (int)($previous['sent_at'] ?? 0) < 60) return true;
    if (ly_rate_limited('login_otp_send', ['user:'.$userId => LY_LOGIN_OTP_MAX_SENDS], 3600)) {
        ly_first_login_otp_error('Too many OTP requests for this account. Please try again after 1 hour.');
        return false;
    }
    $checkoutReturn = (string)($_SESSION['student_checkout_return'] ?? ($_SESSION['first_login_otp']['checkout_return'] ?? ''));
    if (!preg_match('/^payment(?:\.php)?(?:\?[A-Za-z0-9_=&%.-]*)?$/D', $checkoutReturn)) $checkoutReturn = '';
    $code = (string) random_int(100000, 999999);
    $_SESSION['first_login_otp'] = array(
        'user_id' => $userId,
        'name' => $name,
        'email' => $email,
        'code_hash' => hash('sha256', $code),
        'expires_at' => time() + 600,
        // 5 tries per code; the per-account hourly limit (LY_LOGIN_OTP_MAX_WRONG) stops guessing with new codes.
        'attempts' => 0,
        'sent_at' => time(),
        'checkout_return' => $checkoutReturn
    );
    $content = '<p style="text-align:center;margin:25px 0"><span style="display:inline-block;padding:16px 24px;border-radius:14px;background:#fff2e5;color:#70452d;font-size:32px;font-weight:700;letter-spacing:8px">'.htmlspecialchars($code, ENT_QUOTES, 'UTF-8').'</span></p><p>This OTP is valid for 10 minutes. Do not share it with anyone. If you did not try to log in, you can ignore this email.</p>';
    $html = ly_email_template('Verify your first login', 'Hello '.$name.', use this OTP to securely open your student dashboard.', $content);
    if (ly_send_email($email, 'Your Laughter Yogi login OTP', $html)) {
        ly_rate_hit('login_otp_send', ['user:'.$userId => LY_LOGIN_OTP_MAX_SENDS]);
        return true;
    }
    unset($_SESSION['first_login_otp']);
    ly_first_login_otp_error('OTP email could not be sent. Please try again in a few minutes.');
    return false;
}

function ly_first_login_otp_masked_email(): string {
    $email = (string)($_SESSION['first_login_otp']['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return '';
    [$local, $domain] = explode('@', $email, 2);
    $visible = substr($local, 0, min(2, strlen($local)));
    return $visible.'****'.'@'.$domain;
}
