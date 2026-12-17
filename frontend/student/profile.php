<?php if ($message): ?><div class="profile-message <?= $messageType === 'error' ? 'error' : 'success' ?>" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form class="settings-card" method="post" data-save-when-changed>
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
<h2>Personal details</h2>
<label>Full name<input name="full_name" minlength="2" maxlength="150" data-name value="<?= htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
<label>Email address<input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
<label>Phone number<input type="tel" name="phone" data-phone value="<?= htmlspecialchars($student['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
<button class="button orange" style="margin-top:20px" type="submit" name="save_profile">Save changes</button>
</form>
<form class="settings-card" method="post" style="margin-top:18px">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
<h2>Change password</h2>
<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" data-rules required></label>
<label>Confirm new password<input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" data-match="new_password" required></label>
<button class="button" style="margin-top:20px" type="submit" name="change_password">Update password</button>
</form>
<section class="settings-card purchases" style="margin-top:18px">
<h2>My purchases</h2>
<?php if (!empty($purchases)): ?>
<p class="purchases-note">Keep the payment ID if you ever need help with a payment.</p>
<ul class="purchase-list">
<?php foreach ($purchases as $p): $type = ['bundle' => 'Course bundle', 'live' => 'Live class'][$p['purchase_type']] ?? 'Course'; ?>
<li>
<div class="purchase-main"><strong><?= htmlspecialchars(trim((string)$p['title']), ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(date('d M Y', strtotime((string)$p['created_at'])), ENT_QUOTES, 'UTF-8') ?></span></div>
<div class="purchase-side"><b>₹<?= number_format((float)$p['amount'], ((float)$p['amount'] == floor((float)$p['amount'])) ? 0 : 2) ?></b><span class="purchase-paid">Paid</span></div>
<?php if (!empty($p['gateway_payment_id'])): ?><div class="purchase-id">Payment ID: <code><?= htmlspecialchars((string)$p['gateway_payment_id'], ENT_QUOTES, 'UTF-8') ?></code></div><?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p class="purchases-note">No purchases yet. Courses you buy will appear here with the amount, date and payment ID. <a href="../course">Browse courses →</a></p>
<?php endif; ?>
</section>

