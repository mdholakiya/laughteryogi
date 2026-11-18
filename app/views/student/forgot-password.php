<div class="auth-card">
  <span class="eyebrow">Password help</span>
  <h1>Reset password.</h1>
  <?php if ($message): ?><p class="alert <?= $success ? 'success' : 'error' ?>"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <?php if (!$showReset): ?>
  <form method="post" style="display:grid;gap:14px">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <label>Registered email<input type="email" name="email" required></label>
    <button class="btn btn-primary btn-block" name="send_otp">Send OTP →</button>
  </form>
  <?php else: ?>
  <form method="post" style="display:grid;gap:14px">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <label>6-digit OTP<input class="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
    <label>New password<input type="password" name="new_password" minlength="8" required></label>
    <button class="btn btn-primary btn-block" name="reset_password">Change password →</button>
  </form>
  <?php endif; ?>
  <div class="auth-links"><a href="login.php">Back to login</a></div>
</div>
