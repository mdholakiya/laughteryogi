<?php
require 'layout.php';
student_top('Profile & settings', 'profile');
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

$uid = (int) ($_SESSION['student'] ?? 0);
$message = '';
$messageType = 'success';
if (empty($_SESSION['profile_csrf'])) $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['profile_csrf'], $token)) {
        $message = 'Your session expired. Please refresh the page and try again.';
        $messageType = 'error';
    } elseif (isset($_POST['save_profile'])) {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || !$email) {
            $message = 'Please enter a valid name and email address.';
            $messageType = 'error';
        } elseif (strlen($name) > 150 || strlen($phone) > 30) {
            $message = 'Name or phone number is too long.';
            $messageType = 'error';
        } else {
            $duplicate = mysqli_prepare($conn, "SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
            mysqli_stmt_bind_param($duplicate, 'si', $email, $uid);
            mysqli_stmt_execute($duplicate);
            $emailExists = mysqli_num_rows(mysqli_stmt_get_result($duplicate)) > 0;
            if ($emailExists) {
                $message = 'This email address is already registered.';
                $messageType = 'error';
            } else {
                $update = mysqli_prepare($conn, "UPDATE users SET full_name=?,email=?,phone=? WHERE id=? AND role='student'");
                mysqli_stmt_bind_param($update, 'sssi', $name, $email, $phone, $uid);
                if (mysqli_stmt_execute($update)) $message = 'Profile updated successfully.';
                else { $message = 'Profile could not be updated. Please try again.'; $messageType = 'error'; }
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $passwordQuery = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE id=? AND role='student' LIMIT 1");
        mysqli_stmt_bind_param($passwordQuery, 'i', $uid);
        mysqli_stmt_execute($passwordQuery);
        $passwordRow = mysqli_fetch_assoc(mysqli_stmt_get_result($passwordQuery));
        if (!$passwordRow || !password_verify($currentPassword, (string) $passwordRow['password_hash'])) {
            $message = 'Current password is incorrect.'; $messageType = 'error';
        } elseif (strlen($newPassword) < 8) {
            $message = 'New password must have at least 8 characters.'; $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'New password and confirmation do not match.'; $messageType = 'error';
        } elseif (password_verify($newPassword, (string) $passwordRow['password_hash'])) {
            $message = 'New password must be different from the current password.'; $messageType = 'error';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $passwordUpdate = mysqli_prepare($conn, "UPDATE users SET password_hash=? WHERE id=? AND role='student'");
            mysqli_stmt_bind_param($passwordUpdate, 'si', $newHash, $uid);
            if (mysqli_stmt_execute($passwordUpdate)) {
                $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
                $message = 'Password updated successfully.';
            } else { $message = 'Password could not be updated. Please try again.'; $messageType = 'error'; }
        }
    }
}

$studentQuery = mysqli_prepare($conn, "SELECT full_name,email,phone FROM users WHERE id=? AND role='student' LIMIT 1");
mysqli_stmt_bind_param($studentQuery, 'i', $uid);
mysqli_stmt_execute($studentQuery);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($studentQuery));
if (!$student) {
    session_unset(); session_destroy(); header('Location: login.php'); exit;
}
?>
<?php if ($message): ?><div class="profile-message <?= $messageType === 'error' ? 'error' : 'success' ?>" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form class="settings-card" method="post">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['profile_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<h2>Personal details</h2>
<label>Full name<input name="full_name" maxlength="150" value="<?= htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
<label>Email address<input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
<label>Phone number<input name="phone" maxlength="30" value="<?= htmlspecialchars($student['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
<button class="button orange" style="margin-top:20px" type="submit" name="save_profile">Save changes</button>
</form>
<form class="settings-card" method="post" style="margin-top:18px">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['profile_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<h2>Change password</h2>
<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label>
<label>Confirm new password<input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></label>
<button class="button" style="margin-top:20px" type="submit" name="change_password">Update password</button>
</form>
<style>.profile-message{margin:0 0 18px;padding:13px 16px;border-radius:12px;font-weight:600}.profile-message.success{background:#e8f4df;color:#2f6b35;border:1px solid #cbe4c0}.profile-message.error{background:#fff0ed;color:#9b352d;border:1px solid #f1c8c2}</style>
<?php student_bottom(); ?>
