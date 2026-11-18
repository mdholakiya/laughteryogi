<?php
require_once __DIR__.'/email-automation.php';

function ly_first_login_otp_send(int $userId, string $name, string $email): bool {
    if ($userId < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $checkoutReturn = (string)($_SESSION['student_checkout_return'] ?? ($_SESSION['first_login_otp']['checkout_return'] ?? ''));
    if (!preg_match('/^payment\.php(?:\?[A-Za-z0-9_=&%.-]*)?$/D', $checkoutReturn)) $checkoutReturn = '';
    $code = (string) random_int(100000, 999999);
    $_SESSION['first_login_otp'] = array(
        'user_id' => $userId,
        'name' => $name,
        'email' => $email,
        'code_hash' => hash('sha256', $code),
        'expires_at' => time() + 600,
        'attempts' => 0,
        'sent_at' => time(),
        'checkout_return' => $checkoutReturn
    );
    $content = '<p style="text-align:center;margin:25px 0"><span style="display:inline-block;padding:16px 24px;border-radius:14px;background:#fff2e5;color:#70452d;font-size:32px;font-weight:700;letter-spacing:8px">'.htmlspecialchars($code, ENT_QUOTES, 'UTF-8').'</span></p><p>This OTP is valid for 10 minutes. Do not share it with anyone. If you did not try to log in, you can ignore this email.</p>';
    $html = ly_email_template('Verify your first login', 'Hello '.$name.', use this OTP to securely open your student dashboard.', $content);
    if (ly_send_email($email, 'Your Laughter Yogi login OTP', $html)) return true;
    unset($_SESSION['first_login_otp']);
    return false;
}

function ly_first_login_otp_masked_email(): string {
    $email = (string)($_SESSION['first_login_otp']['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return '';
    [$local, $domain] = explode('@', $email, 2);
    $visible = substr($local, 0, min(2, strlen($local)));
    return $visible.str_repeat('*', max(3, strlen($local)-strlen($visible))).'@'.$domain;
}
