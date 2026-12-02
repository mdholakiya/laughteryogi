<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
$uid = ly_require_student();

$csrf = ly_csrf('profile_csrf');
$message = '';
$messageType = 'success';
$fail = function (string $text) use (&$message, &$messageType): void {
    $message = $text;
    $messageType = 'error';
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('profile_csrf', $_POST['csrf_token'] ?? '')) {
        $fail('Your session expired. Please refresh the page and try again.');
    } elseif (isset($_POST['save_profile'])) {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $email = filter_var(strtolower(trim((string)($_POST['email'] ?? ''))), FILTER_VALIDATE_EMAIL);
        $rawPhone = trim((string)($_POST['phone'] ?? ''));
        $phone = $rawPhone === '' ? '' : ly_clean_phone($rawPhone);
        if (strlen($name) > 150) $fail('Name is too long.');
        elseif (!ly_valid_name($name) || !$email) $fail('Please enter a valid name and email address.');
        elseif ($rawPhone !== '' && $phone === '') $fail(LY_PHONE_ERROR);
        elseif (ly_email_taken($email, $uid)) $fail('This email address is already registered.');
        elseif (ly_update_student_profile($uid, $name, $email, $phone)) $message = 'Profile updated successfully.';
        else $fail('Profile could not be updated. Please try again.');
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $hash = ly_student_password_hash($uid);
        if ($hash === null || !password_verify($currentPassword, $hash)) $fail('Current password is incorrect.');
        elseif ($passwordError = ly_password_error($newPassword)) $fail($passwordError);
        elseif ($newPassword !== $confirmPassword) $fail('New password and confirmation do not match.');
        elseif (password_verify($newPassword, $hash)) $fail('New password must be different from the current password.');
        elseif (ly_set_student_password($uid, $newPassword)) {
            $_SESSION['student_pw'] = ly_student_password_sig($uid); // this device stays logged in
            $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
            $csrf = $_SESSION['profile_csrf'];
            $message = 'Password updated successfully.';
        } else $fail('Password could not be updated. Please try again.');
    }
}

$student = ly_find_student_profile($uid);
if (!$student) {
    session_unset();
    session_destroy();
    ly_redirect('login');
}

ly_render('student/profile', [
    'title' => 'My profile',
    'active' => 'profile',
    'csrf' => $csrf,
    'message' => $message,
    'messageType' => $messageType,
    'student' => $student,
    'purchases' => ly_student_purchases((int)ly_student_id()),
], 'student');
