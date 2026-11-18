<?php if ($message): ?><div class="profile-message <?= $messageType === 'error' ? 'error' : 'success' ?>" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form class="settings-card" method="post">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
<h2>Personal details</h2>
<label>Full name<input name="full_name" maxlength="150" value="<?= htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
<label>Email address<input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
<label>Phone number<input name="phone" maxlength="30" value="<?= htmlspecialchars($student['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
<button class="button orange" style="margin-top:20px" type="submit" name="save_profile">Save changes</button>
</form>
<form class="settings-card" method="post" style="margin-top:18px">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
<h2>Change password</h2>
<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label>
<label>Confirm new password<input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></label>
<button class="button" style="margin-top:20px" type="submit" name="change_password">Update password</button>
</form>
<style>.profile-message{margin:0 0 18px;padding:13px 16px;border-radius:12px;font-weight:600}.profile-message.success{background:#e8f4df;color:#2f6b35;border:1px solid #cbe4c0}.profile-message.error{background:#fff0ed;color:#9b352d;border:1px solid #f1c8c2}</style>
